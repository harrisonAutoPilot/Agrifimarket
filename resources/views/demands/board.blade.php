@extends('layouts.app')
@section('title', 'Orders to fill')
@section('content')
  <header class="queue-head">
    <p class="kicker">Supply</p>
    <h1>Orders you can fill</h1>
    <p>Take the whole lot, or the tonnes you have. What is left stays open for another desk.</p>
  </header>
  <form class="filters" method="GET">
    <label>Commodity
      <select name="commodity">
        <option value="">All</option>
        @foreach ($commodities as $commodity)
          <option value="{{ $commodity->id }}" @selected(request('commodity') == $commodity->id)>{{ $commodity->name }}</option>
        @endforeach
      </select>
    </label>
    <label>State
      <select name="state">
        <option value="">All</option>
        @foreach (config('marketplace.states') as $state)
          <option @selected(request('state') === $state)>{{ $state }}</option>
        @endforeach
      </select>
    </label>
    <button class="btn small">Filter</button>
  </form>
  <div class="fill-board">
    @forelse ($orders as $order)
      <article class="fill-card">
        <div class="queue-card-top">
          <div>
            <strong>{{ $order->commodity->name }}</strong>
            <p>{{ $order->code }} · {{ $order->buyer->deskName() }}</p>
          </div>
          <div class="queue-card-figure">
            <b>{{ naira($order->bookPrice(), 0) }}</b>
            <span>per kg</span>
          </div>
        </div>
        <p class="queue-card-line">{{ rtrim(rtrim(number_format((float) $order->remaining(), 2), '0'), '.') }} t still open · {{ str($order->city)->title() }}, {{ $order->state }}</p>
        <button type="button" class="btn small secondary queue-view" data-queue-open="fill-order-{{ $order->id }}">View details</button>
        <dialog class="queue-sheet" id="fill-order-{{ $order->id }}">
          <div class="queue-sheet-body">
            <div class="queue-sheet-bar">
              <div>
                <p class="kicker">Open order</p>
                <h2>{{ $order->commodity->name }}</h2>
                <p class="meta">{{ $order->code }} · {{ $order->buyer->deskName() }}</p>
              </div>
              <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
            </div>
            <div class="queue-facts">
              <div><span>Still open</span><strong>{{ tonnes($order->remaining()) }}</strong></div>
              <div><span>Whole order</span><strong>{{ tonnes($order->quantity) }}</strong></div>
              <div><span>Price</span><strong>{{ naira($order->bookPrice()) }}/kg</strong></div>
              <div><span>Drop-off</span><strong>{{ str($order->city)->title() }}, {{ $order->state }}</strong></div>
              <div><span>Delivery</span><strong>{{ config('marketplace.delivery_types.'.$order->delivery_type) ?? '—' }}</strong></div>
              <div><span>Grade</span><strong>{{ $order->grade ?: '—' }}</strong></div>
              <div><span>Moisture / purity</span><strong>{{ $order->moisture_max !== null ? rtrim(rtrim(number_format((float) $order->moisture_max, 2), '0'), '.') : '—' }}% · {{ $order->purity_min !== null ? rtrim(rtrim(number_format((float) $order->purity_min, 2), '0'), '.') : '—' }}%</strong></div>
              <div><span>Payment</span><strong>{{ $order->payment_days ? $order->payment_days.' days' : '—' }}</strong></div>
            </div>
            @if ($order->address)
              <p class="queue-note">{{ $order->address }}</p>
            @endif
            @if ($order->description)
              <p class="queue-note">{{ $order->description }}</p>
            @endif
            <form class="stack fill-offer fill-commit" method="POST" action="{{ route('demands.accept.store', $order) }}" data-crop="{{ $order->commodity->name }}" data-open="{{ $order->remaining() }}">
              @csrf
              <label>Tonnes you can deliver
                <input class="fill-qty" type="number" step="0.01" min="0.1" max="{{ $order->remaining() }}" name="quantity" value="{{ old('quantity', $order->remaining()) }}" data-open="{{ $order->remaining() }}" required>
              </label>
              <p class="queue-hint fill-left" data-whole="{{ $order->remaining() }}">The whole lot. Nothing stays open.</p>
              <label>Your price per kg
                <input type="number" step="0.01" min="1" max="{{ $order->bookPrice() }}" name="price_per_kg" value="{{ old('price_per_kg', $order->bookPrice()) }}" required>
              </label>
              <label>Movement
                <select name="delivery_mode">
                  <option value="platform">Ask AgrifiMarket hauliers</option>
                  <option value="self">I will deliver</option>
                </select>
              </label>
              @if ($order->moisture_max !== null)
                <input type="hidden" name="moisture" value="{{ $order->moisture_max }}">
              @endif
              @if ($order->purity_min !== null)
                <input type="hidden" name="purity" value="{{ $order->purity_min }}">
              @endif
              @if ($order->grade)
                <input type="hidden" name="grade" value="{{ $order->grade }}">
              @endif
              <input type="hidden" name="logistics_cost" value="0">
              <input type="hidden" name="state" value="{{ auth()->user()->state }}">
              <input type="hidden" name="city" value="{{ auth()->user()->city }}">
              <input type="hidden" name="address" value="{{ auth()->user()->address }}">
              <button class="btn">Deliver these tonnes</button>
            </form>
          </div>
        </dialog>
      </article>
    @empty
      <p class="queue-empty">No open order matches this filter.</p>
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
    const tonnes = (amount) => {
      const number = Number(amount);
      return (Number.isInteger(number) ? number.toLocaleString() : number.toLocaleString(undefined, { maximumFractionDigits: 2 })) + ' t';
    };
    document.querySelectorAll('.fill-qty').forEach((input) => {
      const note = input.closest('form').querySelector('.fill-left');
      const open = Number(input.dataset.open);
      const paint = () => {
        const qty = Number(input.value);
        const left = Math.max(0, open - qty);
        note.textContent = left <= 0.001
          ? 'The whole lot. Nothing stays open.'
          : tonnes(left) + ' stays open for another desk.';
      };
      input.addEventListener('input', paint);
      paint();
    });
  </script>
  @include('partials.fill-confirm')
@endsection
