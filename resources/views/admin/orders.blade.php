@extends('layouts.app')
@section('title', 'Buy orders')
@section('content')
  <header class="queue-head">
    <p class="kicker">Operator</p>
    <h1>Buy orders</h1>
    <p>Awaiting publishing are still with the desk. Published orders are on the book for suppliers. The other states are paused, matched, filled, sent back, withdrawn, draft, and expired.</p>
  </header>

  <nav class="order-filters" aria-label="Order state">
    <a href="{{ route('admin.orders') }}" @class(['is-on' => $selected === 'all'])>All <b>{{ $total }}</b></a>
    @foreach ($states as $status => $label)
      <a href="{{ route('admin.orders', ['status' => $status]) }}" @class(['is-on' => $selected === $status])>{{ $label }} <b>{{ (int) ($counts[$status] ?? 0) }}</b></a>
    @endforeach
  </nav>

  <div class="book-list">
    @forelse ($orders as $order)
      <article class="book-row">
        <div>
          <strong>{{ $order->commodity->name }}</strong>
          <p>{{ $order->code }} · {{ $order->buyer->deskName() }} · {{ rtrim(rtrim(number_format((float) $order->quantity, 2), '0'), '.') }} t · {{ str($order->city)->title() }}, {{ $order->state }}</p>
        </div>
        <div class="book-row-price">
          <b>{{ naira($order->price_per_kg, 0) }}</b>
          <span>Buyer bid</span>
          @if ($order->published_price_per_kg)
            <span>Book {{ naira($order->published_price_per_kg, 0) }}</span>
          @endif
        </div>
        <span class="badge" data-status="{{ $order->status }}">{{ $states[$order->status] ?? status_label('listing_statuses', $order->status) }}</span>
        <button type="button" class="btn small secondary" data-queue-open="book-order-{{ $order->id }}">View details</button>
        @include('admin.partials.order-sheet', ['order' => $order, 'sheetId' => 'book-order-'.$order->id])
      </article>
    @empty
      <p class="queue-empty">No buy orders in this set.</p>
    @endforelse
  </div>
  {{ $orders->links() }}
  <script>
    document.querySelectorAll('[data-queue-open]').forEach((button) => {
      button.addEventListener('click', () => {
        document.getElementById(button.dataset.queueOpen)?.showModal();
      });
    });
    document.querySelectorAll('.queue-sheet').forEach((sheet) => {
      sheet.addEventListener('click', (event) => {
        if (event.target === sheet) sheet.close();
      });
    });
  </script>
@endsection
