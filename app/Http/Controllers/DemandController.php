<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\DemandRequest;
use App\Models\User;
use App\Services\MatchingService;
use App\Services\NotificationService;
use App\Services\TradeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemandController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === 'buyer', 403);

        return view('demands.index', [
            'orders' => DemandRequest::query()->with('commodity')->where('user_id', $request->user()->id)->latest()->paginate(12),
        ]);
    }

    public function board(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['farmer', 'aggregator'], true), 403);

        $orders = DemandRequest::query()
            ->with(['commodity', 'buyer'])
            ->where('status', 'active')
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->string('state')))
            ->when($request->filled('commodity'), fn ($q) => $q->where('commodity_id', $request->integer('commodity')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('demands.board', [
            'orders' => $orders,
            'commodities' => Commodity::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        abort_unless(request()->user()->role === 'buyer', 403);

        return view('demands.form', [
            'order' => new DemandRequest([
                'delivery_type' => 'pickup',
                'payment_days' => 7,
                'grade' => 'FAQ',
                'moisture_max' => 13,
                'purity_min' => 98,
                'status' => 'review',
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->addDays(14)->toDateString(),
            ]),
            'commodities' => Commodity::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, NotificationService $notifications)
    {
        abort_unless($request->user()->role === 'buyer', 403);
        $order = DemandRequest::create([
            ...$this->validated($request),
            'status' => 'review',
            'published_price_per_kg' => null,
            'code' => 'TMP',
            'user_id' => $request->user()->id,
            'quantity_filled' => 0,
        ]);
        $order->update(['code' => 'DEM-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)]);
        $order->load('commodity');

        $notifications->sendMany(
            User::query()->where('role', 'admin')->get(),
            'Buy order to publish',
            $request->user()->deskName().' posted '.$order->code.' for '.$order->commodity->name.' at '.naira($order->price_per_kg).'/kg. Set the book price, then publish it.',
            route('admin.home')
        );

        return redirect()->route('demands.index')->with('status', $order->code.' is with the operator. It goes on the book after they set a price.');
    }

    public function edit(DemandRequest $demand)
    {
        $this->owns(request(), $demand);

        return view('demands.form', [
            'order' => $demand,
            'commodities' => Commodity::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, DemandRequest $demand, MatchingService $matching)
    {
        $this->owns($request, $demand);
        abort_unless(in_array($demand->status, ['draft', 'review', 'active', 'paused'], true), 422);
        $data = $this->validated($request);
        $priceChanged = round((float) $data['price_per_kg'], 2) !== round((float) $demand->price_per_kg, 2);
        if ($demand->status !== 'active' || $priceChanged) {
            $data['status'] = 'review';
            $data['published_price_per_kg'] = null;
        } else {
            $data['status'] = $demand->status;
        }
        $demand->update($data);
        $matching->refreshDemand($demand->fresh());

        return redirect()->route('demands.index')->with('status', $demand->code.' updated.');
    }

    public function status(Request $request, DemandRequest $demand, MatchingService $matching)
    {
        $this->owns($request, $demand);
        $allowed = $demand->status === 'review' ? ['withdrawn'] : ['paused', 'withdrawn'];
        $status = $request->validate(['status' => ['required', Rule::in($allowed)]])['status'];
        $demand->update(['status' => $status]);
        $matching->refreshDemand($demand->fresh());

        return back()->with('status', $demand->code.' marked '.status_label('listing_statuses', $status).'.');
    }

    public function acceptForm(DemandRequest $demand)
    {
        abort_unless(in_array(request()->user()->role, ['farmer', 'aggregator'], true), 403);
        abort_unless($demand->status === 'active', 404);
        $demand->load(['commodity', 'buyer']);

        return view('demands.accept', ['order' => $demand]);
    }

    public function accept(Request $request, DemandRequest $demand, TradeService $trades)
    {
        abort_unless(in_array($request->user()->role, ['farmer', 'aggregator'], true), 403);
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'price_per_kg' => ['required', 'numeric', 'min:1'],
            'moisture' => ['nullable', 'numeric', 'min:0', 'max:40'],
            'purity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grade' => ['nullable', Rule::in(config('marketplace.grades'))],
            'delivery_mode' => ['required', Rule::in(['self', 'platform'])],
            'logistics_cost' => ['nullable', 'numeric', 'min:0'],
            'state' => ['required', Rule::in(config('marketplace.states'))],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:200'],
        ]);

        $trade = $trades->acceptDemand($request->user(), $demand, $data);
        $left = $demand->fresh()->remaining();
        $note = $left > 0.001
            ? tonnes($data['quantity']).' is on '.$trade->code.'. '.tonnes($left).' stays open for another desk.'
            : 'The whole lot is on '.$trade->code.'.';

        return redirect()->route('trades.show', $trade)->with('status', $note);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'commodity_id' => ['required', 'exists:commodities,id'],
            'quantity' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'price_per_kg' => ['required', 'numeric', 'min:1'],
            'moisture_max' => ['nullable', 'numeric', 'min:0', 'max:40'],
            'purity_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grade' => ['nullable', Rule::in(config('marketplace.grades'))],
            'delivery_type' => ['required', Rule::in(array_keys(config('marketplace.delivery_types')))],
            'state' => ['required', Rule::in(config('marketplace.states'))],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:200'],
            'payment_days' => ['required', 'integer', 'min:1', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
    }

    private function owns(Request $request, DemandRequest $demand): void
    {
        abort_unless($request->user()->role === 'buyer' && $demand->user_id === $request->user()->id, 403);
    }
}
