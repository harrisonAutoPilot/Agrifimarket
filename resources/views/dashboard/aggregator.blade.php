@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
  <header class="queue-head buyer-head">
    <div>
      <p class="kicker">Aggregator</p>
      <h1>{{ auth()->user()->deskName() }}</h1>
      <p>Open lots you can fill in full, or in part. What you leave stays on the board.</p>
    </div>
    <a class="btn" href="{{ route('demands.board') }}">Orders to fill</a>
  </header>

  <div class="buyer-figures">
    <article>
      <b>{{ naira(auth()->user()->wallet->balance ?? 0, 0) }}</b>
      <span>Wallet</span>
    </article>
    <article>
      <b>{{ $openCount }}</b>
      <span>{{ $openCount === 1 ? 'Order still open' : 'Orders still open' }} · {{ tonnes($openTonnes) }}</span>
    </article>
    <article>
      <b>{{ $moving }}</b>
      <span>{{ $moving === 1 ? 'Trade still moving' : 'Trades still moving' }}</span>
    </article>
    <article>
      <b>{{ $supplies }}</b>
      <span>{{ $supplies === 1 ? 'Live supply lot' : 'Live supply lots' }}</span>
    </article>
  </div>

  <div class="buyer-grid">
    <section class="panel">
      <div class="split">
        <h2>Open to fill</h2>
        <a href="{{ route('demands.board') }}">The board</a>
      </div>
      @forelse ($openOrders as $order)
        <div class="buyer-row">
          <div>
            <a href="{{ route('demands.accept', $order) }}"><strong>{{ $order->commodity->name }}</strong></a>
            <p class="meta">{{ $order->code }} · {{ $order->buyer->deskName() }} · {{ str($order->city)->title() }}, {{ $order->state }}</p>
          </div>
          <div class="buyer-row-end">
            <b>{{ tonnes($order->remaining()) }}</b>
            <span class="meta">{{ naira($order->bookPrice(), 0) }}/kg</span>
          </div>
        </div>
      @empty
        <p class="meta">No open order. New lots land here after the operator publishes them.</p>
      @endforelse
      @if ($matches > 0)
        <p class="buyer-more"><a href="{{ route('matches.index') }}">{{ $matches }} {{ str('match')->plural($matches) }} ready to agree</a></p>
      @endif
    </section>

    <section class="panel">
      <div class="split">
        <h2>Your trades</h2>
        <a href="{{ route('trades.index') }}">Trade file</a>
      </div>
      @forelse ($trades as $trade)
        <div class="buyer-row">
          <div>
            <a href="{{ route('trades.show', $trade) }}"><strong>{{ $trade->code }}</strong></a>
            <p class="meta">{{ $trade->commodity->name }}</p>
          </div>
          <span class="meta">{{ status_label('trade_statuses', $trade->status) }}</span>
        </div>
      @empty
        <p class="meta">No trades on this desk yet.</p>
      @endforelse
    </section>
  </div>
@endsection
