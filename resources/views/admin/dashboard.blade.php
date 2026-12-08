@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
  <header class="queue-head">
    <p class="kicker">Operator</p>
    <h1>Desk</h1>
    <p>Orders waiting on a price, trades still moving, and the margin kept on the book.</p>
  </header>

  <div class="buyer-figures">
    <article>
      <b>{{ naira(auth()->user()->wallet->balance ?? 0, 0) }}</b>
      <span>Wallet</span>
    </article>
    <article>
      <b>{{ $orderCount }}</b>
      <span>{{ $orderCount === 1 ? 'Order to publish' : 'Orders to publish' }}</span>
    </article>
    <article>
      <b>{{ $moving }}</b>
      <span>{{ $moving === 1 ? 'Trade still moving' : 'Trades still moving' }}</span>
    </article>
    <article>
      <b>{{ naira($margin, 0) }}</b>
      <span>Book margin kept</span>
    </article>
  </div>

  <div class="buyer-grid">
    <section class="panel">
      <div class="split">
        <h2>Waiting for a price</h2>
        <span class="meta"><a href="{{ route('admin.home') }}">Queue</a> · <a href="{{ route('admin.orders') }}">All buy orders</a></span>
      </div>
      @forelse ($orders as $order)
        <div class="buyer-row">
          <div>
            <strong>{{ $order->commodity->name }}</strong>
            <p class="meta">{{ $order->code }} · {{ $order->buyer->deskName() }} · {{ $order->city }}, {{ $order->state }}</p>
          </div>
          <div class="buyer-row-end">
            <b>{{ naira($order->price_per_kg, 0) }}</b>
            <span class="meta">Buyer bid /kg</span>
          </div>
        </div>
      @empty
        <p class="meta">No buy order is waiting. New posts from buyers land here before they go on the book.</p>
      @endforelse
    </section>

    <section class="panel">
      <div class="split">
        <h2>Recent trades</h2>
        <a href="{{ route('admin.trades') }}">Trade file</a>
      </div>
      @forelse ($trades as $trade)
        <div class="buyer-row">
          <div>
            <a href="{{ route('trades.show', $trade) }}"><strong>{{ $trade->code }}</strong></a>
            <p class="meta">{{ $trade->commodity->name }} · {{ $trade->buyer->deskName() }}</p>
          </div>
          <span class="meta">{{ status_label('trade_statuses', $trade->status) }}</span>
        </div>
      @empty
        <p class="meta">No trades yet.</p>
      @endforelse
    </section>
  </div>
@endsection
