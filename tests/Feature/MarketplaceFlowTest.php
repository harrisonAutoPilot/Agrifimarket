<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\DemandRequest;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_desk_and_settlement_flow(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('AgrifiMarket');
        $this->get('/prices')->assertOk()->assertSee('White maize');
        $this->get('/orders')->assertOk()->assertSee('Soybeans');
        $this->get('/marketplace')->assertOk()->assertSee('NPK');

        $buyer = User::query()->where('email', 'ibrahim.bello@agrifimarket.test')->firstOrFail();
        $supplier = User::query()->where('email', 'amina.yusuf@agrifimarket.test')->firstOrFail();
        $trade = Trade::query()->where('status', 'delivered')->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('trades.transition', $trade), [
                'status' => 'quality_verified',
                'note' => 'Moisture within the order.',
            ])
            ->assertRedirect();

        $this->actingAs($buyer)->post(route('trades.pay', $trade))->assertRedirect();

        $trade->refresh();
        $supplier->wallet->refresh();

        $this->assertSame('payment_settled', $trade->status);
        $this->assertGreaterThan(1500000, (float) $supplier->wallet->balance);

        $this->actingAs($supplier)->get(route('matches.index'))->assertOk();
        $this->actingAs($buyer)->get(route('trades.show', $trade))->assertOk()->assertSee($trade->code);
    }

    public function test_buyer_under_review_opens_the_dashboard(): void
    {
        $this->seed();

        $buyer = User::query()->where('email', 'ibrahim.bello@agrifimarket.test')->firstOrFail();
        $buyer->update(['status' => 'under_review', 'approved_at' => null]);

        $this->post('/login', [
            'email' => $buyer->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($buyer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sahel Mills')
            ->assertSee('Open orders');

        foreach ([
            'demands.index',
            'trades.index',
            'matches.index',
            'wallet.index',
            'notifications.index',
            'profile.edit',
            'calculator.index',
            'prices.index',
        ] as $name) {
            $this->actingAs($buyer)->get(route($name))->assertOk();
        }

        $this->actingAs($buyer)->get(route('prices.index'))->assertSee('Dashboard');

        $farmer = User::query()->where('email', 'hassan.bello@agrifimarket.test')->firstOrFail();
        $this->actingAs($farmer)->get(route('dashboard'))->assertRedirect(route('onboarding'));
    }

    public function test_operator_sets_the_book_price_before_an_order_is_published(): void
    {
        $this->seed();

        $buyer = User::query()->where('email', 'ibrahim.bello@agrifimarket.test')->firstOrFail();
        $admin = User::query()->where('email', 'ada.okonkwo@agrifimarket.test')->firstOrFail();
        $supplier = User::query()->where('email', 'chinedu.okafor@agrifimarket.test')->firstOrFail();
        $commodity = Commodity::query()->where('name', 'White maize')->firstOrFail();

        $this->actingAs($buyer)->post(route('demands.store'), [
            'commodity_id' => $commodity->id,
            'quantity' => 10,
            'price_per_kg' => 400,
            'moisture_max' => 13,
            'purity_min' => 97,
            'grade' => 'FAQ',
            'delivery_type' => 'pickup',
            'state' => 'Kano',
            'city' => 'Kano',
            'payment_days' => 7,
            'description' => 'Operator price check lot',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(14)->toDateString(),
        ])->assertRedirect(route('demands.index'));

        $order = DemandRequest::query()->where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame('review', $order->status);
        $this->assertNull($order->published_price_per_kg);
        $this->get(route('orders.index'))->assertDontSee('Operator price check lot');
        $this->actingAs($admin)->get(route('admin.home'))->assertOk()->assertSee($order->code)->assertSee('Buyer bid');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Yet to publish')->assertSee($order->code);

        $this->actingAs($admin)->post(route('admin.orders.publish', $order), [
            'published_price_per_kg' => 500,
        ])->assertSessionHasErrors('published_price_per_kg');

        $this->actingAs($admin)->post(route('admin.orders.publish', $order), [
            'published_price_per_kg' => 360,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('active', $order->status);
        $this->assertEquals(360, (float) $order->published_price_per_kg);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('Yet to publish');
        $this->get(route('orders.index'))->assertSee('Operator price check lot')->assertSee('₦360.00');
        $this->actingAs($buyer)->get(route('demands.index'))
            ->assertOk()
            ->assertSee('₦400.00')
            ->assertDontSee('Book')
            ->assertDontSee('₦360.00');

        $this->actingAs($supplier)->post(route('demands.accept.store', $order), [
            'quantity' => 2,
            'price_per_kg' => 360,
            'moisture' => 12,
            'purity' => 98,
            'grade' => 'FAQ',
            'delivery_mode' => 'self',
            'state' => 'Kano',
            'city' => 'Kano',
        ])->assertRedirect();

        $trade = Trade::query()->where('demand_request_id', $order->id)->firstOrFail();
        $this->assertEquals(80000, (float) $trade->desk_margin);
        $this->assertGreaterThan((float) $trade->supplier_net, (float) $trade->buyer_total);
    }

    public function test_operator_menu_opens_on_the_dashboard(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'ada.okonkwo@agrifimarket.test')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Queue')
            ->assertSeeInOrder(['Dashboard', 'Queue', 'Buy orders']);
    }

    public function test_operator_can_browse_buy_orders_by_state(): void
    {
        $this->seed();

        $buyer = User::query()->where('email', 'ibrahim.bello@agrifimarket.test')->firstOrFail();
        $admin = User::query()->where('email', 'ada.okonkwo@agrifimarket.test')->firstOrFail();
        $commodity = Commodity::query()->where('name', 'White maize')->firstOrFail();

        $this->actingAs($buyer)->post(route('demands.store'), [
            'commodity_id' => $commodity->id,
            'quantity' => 6,
            'price_per_kg' => 410,
            'moisture_max' => 13,
            'purity_min' => 97,
            'grade' => 'FAQ',
            'delivery_type' => 'pickup',
            'state' => 'Kano',
            'city' => 'Kano',
            'payment_days' => 7,
            'description' => 'State book check lot',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(14)->toDateString(),
        ])->assertRedirect(route('demands.index'));

        $waiting = DemandRequest::query()->where('description', 'State book check lot')->firstOrFail();
        $published = DemandRequest::query()->where('status', 'active')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('Awaiting publishing')
            ->assertSee('Published')
            ->assertSee($waiting->code)
            ->assertSee($published->code);

        $this->actingAs($admin)->get(route('admin.orders', ['status' => 'review']))
            ->assertOk()
            ->assertSee($waiting->code)
            ->assertDontSee($published->code);

        $this->actingAs($admin)->get(route('admin.orders', ['status' => 'active']))
            ->assertOk()
            ->assertSee($published->code)
            ->assertDontSee($waiting->code);
    }

    public function test_an_aggregator_can_fill_part_of_an_order_and_leave_the_rest_open(): void
    {
        $this->seed();

        $buyer = User::query()->where('email', 'ibrahim.bello@agrifimarket.test')->firstOrFail();
        $admin = User::query()->where('email', 'ada.okonkwo@agrifimarket.test')->firstOrFail();
        $aggregator = User::query()->where('email', 'amina.yusuf@agrifimarket.test')->firstOrFail();
        $farmer = User::query()->where('email', 'chinedu.okafor@agrifimarket.test')->firstOrFail();
        $commodity = Commodity::query()->where('name', 'White maize')->firstOrFail();

        $this->actingAs($buyer)->post(route('demands.store'), [
            'commodity_id' => $commodity->id,
            'quantity' => 10,
            'price_per_kg' => 400,
            'moisture_max' => 13,
            'purity_min' => 97,
            'grade' => 'FAQ',
            'delivery_type' => 'pickup',
            'state' => 'Kano',
            'city' => 'Kano',
            'payment_days' => 7,
            'description' => 'Split lot for two desks',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(14)->toDateString(),
        ])->assertRedirect();

        $order = DemandRequest::query()->where('description', 'Split lot for two desks')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.orders.publish', $order), [
            'published_price_per_kg' => 360,
        ])->assertRedirect();

        $this->actingAs($aggregator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open to fill')
            ->assertSee('Still open')
            ->assertSee($order->code);

        $this->actingAs($aggregator)->get(route('demands.board'))
            ->assertOk()
            ->assertSee('View details')
            ->assertSee('Tonnes you can deliver')
            ->assertSee('stays open for another desk')
            ->assertSee('Can you deliver this quantity?');

        $this->actingAs($aggregator)->get(route('demands.accept', $order))
            ->assertOk()
            ->assertSee('Agree this trade')
            ->assertSee('Can you deliver this quantity?')
            ->assertSee('Yes, I can deliver this');

        $this->actingAs($buyer)->get(route('dashboard'))->assertDontSee('Still open');

        $offer = [
            'price_per_kg' => 360,
            'moisture' => 12,
            'purity' => 98,
            'grade' => 'FAQ',
            'delivery_mode' => 'platform',
            'state' => 'Kaduna',
            'city' => 'Giwa',
        ];

        $this->actingAs($aggregator)->post(route('demands.accept.store', $order), [
            ...$offer,
            'quantity' => 12,
        ])->assertSessionHasErrors('quantity');

        $this->actingAs($aggregator)->post(route('demands.accept.store', $order), [
            ...$offer,
            'quantity' => 4,
        ])->assertRedirect()->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('active', $order->status);
        $this->assertEquals(4, (float) $order->quantity_filled);
        $this->assertEquals(6, $order->remaining());

        $this->actingAs($aggregator)->get(route('demands.board'))
            ->assertOk()
            ->assertSee($order->code);

        $this->actingAs($farmer)->post(route('demands.accept.store', $order), [
            'quantity' => 6,
            'price_per_kg' => 360,
            'moisture' => 12,
            'purity' => 98,
            'grade' => 'FAQ',
            'delivery_mode' => 'self',
            'state' => 'Kano',
            'city' => 'Kano',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('matched', $order->status);
        $this->assertEquals(10, (float) $order->quantity_filled);
        $this->assertSame(2, Trade::query()->where('demand_request_id', $order->id)->count());
        $this->actingAs($aggregator)->get(route('demands.board'))->assertDontSee($order->code);
    }
}
