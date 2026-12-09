<?php

namespace App\Http\Controllers;

use App\Models\DemandRequest;
use App\Models\MatchSuggestion;
use App\Models\Price;
use App\Models\SupplyListing;
use App\Models\Trade;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.home');
        }

        $trades = Trade::query()
            ->with('commodity')
            ->where(function ($q) use ($user) {
                $q->where('buyer_id', $user->id)
                    ->orWhere('supplier_id', $user->id)
                    ->orWhere('logistics_user_id', $user->id)
                    ->orWhere('insurer_user_id', $user->id);
            })
            ->latest()
            ->limit(6)
            ->get();

        $matches = MatchSuggestion::query()
            ->where('status', 'suggested')
            ->where(function ($q) use ($user) {
                $q->whereHas('supply', fn ($s) => $s->where('user_id', $user->id))
                    ->orWhereHas('demand', fn ($d) => $d->where('user_id', $user->id));
            })
            ->count();

        if ($user->role === 'buyer') {
            return view('dashboard.buyer', $this->buyerDesk($user, $matches));
        }

        if ($user->role === 'aggregator') {
            return view('dashboard.aggregator', $this->aggregatorDesk($user, $matches, $trades));
        }

        return view('dashboard.home', [
            'trades' => $trades,
            'prices' => Price::query()->with(['commodity', 'market'])->latest('recorded_on')->limit(5)->get(),
            'matches' => $matches,
            'activeSupplies' => SupplyListing::query()->where('user_id', $user->id)->where('status', 'active')->count(),
            'activeDemands' => DemandRequest::query()->where('status', 'active')->count(),
            'myDemands' => DemandRequest::query()->where('user_id', $user->id)->where('status', 'active')->count(),
        ]);
    }

    private function aggregatorDesk($user, int $matches, $trades): array
    {
        $openOrders = DemandRequest::query()
            ->with(['commodity', 'buyer'])
            ->where('status', 'active')
            ->latest()
            ->get();

        return [
            'trades' => $trades,
            'matches' => $matches,
            'openOrders' => $openOrders->take(5),
            'openCount' => $openOrders->count(),
            'openTonnes' => $openOrders->sum(fn (DemandRequest $order) => $order->remaining()),
            'moving' => Trade::query()->where('supplier_id', $user->id)->whereNot('status', 'closed')->count(),
            'supplies' => SupplyListing::query()->where('user_id', $user->id)->where('status', 'active')->count(),
        ];
    }

    private function buyerDesk($user, int $matches): array
    {
        $openOrders = DemandRequest::query()
            ->with('commodity')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->get();

        $withOperator = DemandRequest::query()
            ->with('commodity')
            ->where('user_id', $user->id)
            ->where('status', 'review')
            ->latest()
            ->get();

        $commodityIds = DemandRequest::query()
            ->where('user_id', $user->id)
            ->distinct()
            ->pluck('commodity_id');

        $attention = Trade::query()
            ->with(['commodity', 'supplier'])
            ->where('buyer_id', $user->id)
            ->whereIn('status', ['trade_agreed', 'delivered', 'quality_verified', 'payment_settled', 'disputed'])
            ->latest()
            ->limit(5)
            ->get();

        return [
            'openOrders' => $openOrders->take(5),
            'withOperator' => $withOperator,
            'openCount' => $openOrders->count(),
            'openTonnes' => $openOrders->sum(fn (DemandRequest $order) => $order->remaining()),
            'matches' => $matches,
            'moving' => Trade::query()->where('buyer_id', $user->id)->whereNot('status', 'closed')->count(),
            'attention' => $attention,
            'prices' => Price::query()
                ->with(['commodity', 'market'])
                ->when($commodityIds->isNotEmpty(), fn ($q) => $q->whereIn('commodity_id', $commodityIds))
                ->latest('recorded_on')
                ->latest('id')
                ->limit(4)
                ->get(),
        ];
    }
}
