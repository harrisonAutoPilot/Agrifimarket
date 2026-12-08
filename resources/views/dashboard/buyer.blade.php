@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
  <header class="queue-head buyer-head">
    <div>
      <p class="kicker">Buyer</p>
      <h1>{{ auth()->user()->deskName() }}</h1>
      <p>Orders on the book, lots that match them, and trades waiting on this desk.</p>
    </div>
    <a class="btn" href="{{ route('demands.create') }}">Post an order</a>
  </header>

  <div class="buyer-figures">
    <article>
      <b>{{ naira(auth()->user()->wallet->balance ?? 0, 0) }}</b>
      <span>Wallet</span>
    </article>
    <article>
      <b>{{ $openCount }}</b>
      <span>{{ $openCount === 1 ? 'Open order' : 'Open orders' }} · {{ tonnes($openTonnes) }} still to fill</span>
    </article>
    <article>
      <b>{{ $matches }}</b>
      <span>{{ $matches === 1 ? 'Match waiting' : 'Matches waiting' }}</span>
    </article>
    <article>
      <b>{{ $moving }}</b>
      <span>{{ $moving === 1 ? 'Trade still moving' : 'Trades still moving' }}</span>
    </article>
  </div>

  <div class="buyer-grid">
    <section class="panel">
      <div class="split">
        <h2>Open orders</h2>
        <a href="{{ route('demands.index') }}">All orders</a>
      </div>
      @foreach ($withOperator as $order)
        <div class="buyer-row">
          <div>
            <a href="{{ route('demands.edit', $order) }}"><strong>{{ $order->commodity->name }}</strong></a>
            <p class="meta">{{ $order->code }} · with the operator</p>
          </div>
          <div class="buyer-row-end">
            <b>{{ tonnes($order->quantity) }}</b>
            <span class="meta">Your bid {{ naira($order->price_per_kg, 0) }}/kg</span>
          </div>
        </div>
      @endforeach
      @forelse ($openOrders as $order)
        <div class="buyer-row">
          <div>
            <a href="{{ route('demands.edit', $order) }}"><strong>{{ $order->commodity->name }}</strong></a>
            <p class="meta">{{ $order->code }} · {{ $order->city }}, {{ $order->state }}</p>
          </div>
          <div class="buyer-row-end">
            <b>{{ tonnes($order->remaining()) }}</b>
            <span class="meta">{{ naira($order->price_per_kg, 0) }}/kg</span>
          </div>
        </div>
      @empty
        @if ($withOperator->isEmpty())
          <p class="meta">No open order. Post one with quantity, price, and the grade you will accept.</p>
        @endif
      @endforelse
    </section>

    <section class="panel">
      <div class="split">
        <h2>Needs you</h2>
        <a href="{{ route('trades.index') }}">Trade file</a>
      </div>
      @forelse ($attention as $trade)
        <div class="buyer-row">
          <div>
            <a href="{{ route('trades.show', $trade) }}"><strong>{{ $trade->code }}</strong></a>
            <p class="meta">{{ $trade->commodity->name }} · {{ $trade->supplier->deskName() }}</p>
          </div>
          <span class="meta buyer-next">
            @if ($trade->status === 'trade_agreed') Issue the contract
            @elseif ($trade->status === 'delivered') Confirm quality
            @elseif ($trade->status === 'quality_verified') Pay {{ naira($trade->buyer_total, 0) }}
            @elseif ($trade->status === 'payment_settled') Close the file
            @else Dispute is open
            @endif
          </span>
        </div>
      @empty
        <p class="meta">Nothing is waiting on you. Matches and moving lots show up here when they need a decision.</p>
      @endforelse
      @if ($matches > 0)
        <p class="buyer-more"><a href="{{ route('matches.index') }}">{{ $matches }} {{ str('match')->plural($matches) }} ready to agree</a></p>
      @endif
    </section>
  </div>

  <section class="panel buyer-prices">
    <div class="split">
      <h2>Prices on your book</h2>
      <a href="{{ route('prices.index') }}">Full price book</a>
    </div>
    <div class="buyer-price-row">
      @forelse ($prices as $price)
        <article>
          <span class="meta">{{ $price->market->name }} · {{ $price->recorded_on->format('d M') }}</span>
          <strong>{{ $price->commodity->name }}</strong>
          <b>{{ naira($price->price_per_kg, 0) }}<small>/kg</small></b>
        </article>
      @empty
        <p class="meta">Official prices will sit here once a market day is published.</p>
      @endforelse
    </div>
  </section>
@endsection
