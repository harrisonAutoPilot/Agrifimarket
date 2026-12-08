<dialog class="queue-sheet" id="{{ $sheetId }}">
  <div class="queue-sheet-body">
    <div class="queue-sheet-bar">
      <div>
        <p class="kicker">Buy order</p>
        <h2>{{ $order->commodity->name }}</h2>
        <p class="meta">{{ $order->code }} · {{ $order->buyer->deskName() }} · {{ config('marketplace.operator_order_states.'.$order->status) ?? status_label('listing_statuses', $order->status) }}</p>
      </div>
      <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
    </div>
    <div class="queue-facts">
      <div><span>Buyer bid</span><strong>{{ naira($order->price_per_kg) }}/kg</strong></div>
      <div><span>Book price</span><strong>{{ $order->published_price_per_kg ? naira($order->published_price_per_kg).'/kg' : ($order->status === 'active' ? 'Same as the bid' : 'Not set') }}</strong></div>
      <div><span>Quantity</span><strong>@if ((float) $order->quantity_filled > 0){{ tonnes($order->remaining()) }} open of {{ tonnes($order->quantity) }}@else{{ tonnes($order->quantity) }}@endif</strong></div>
      <div><span>Drop-off</span><strong>{{ str($order->city)->title() }}, {{ $order->state }}</strong></div>
      <div><span>Delivery</span><strong>{{ config('marketplace.delivery_types.'.$order->delivery_type) ?? '—' }}</strong></div>
      <div><span>Grade</span><strong>{{ $order->grade ?: '—' }}</strong></div>
      <div><span>Moisture / purity</span><strong>{{ $order->moisture_max !== null ? rtrim(rtrim(number_format((float) $order->moisture_max, 2), '0'), '.') : '—' }}% · {{ $order->purity_min !== null ? rtrim(rtrim(number_format((float) $order->purity_min, 2), '0'), '.') : '—' }}%</strong></div>
      <div><span>Payment</span><strong>{{ $order->payment_days ? $order->payment_days.' days' : '—' }}</strong></div>
      <div><span>Open until</span><strong>{{ $order->ends_on?->format('j M Y') ?? '—' }}</strong></div>
      <div><span>Buyer</span><strong>{{ $order->buyer->name }}</strong></div>
      <div><span>Contact</span><strong>{{ $order->buyer->phone ?: $order->buyer->email }}</strong></div>
    </div>
    @if ($order->address)
      <p class="queue-note">{{ $order->address }}</p>
    @endif
    @if ($order->description)
      <p class="queue-note">{{ $order->description }}</p>
    @endif
    @if ($order->status === 'review')
      <form class="queue-publish" method="POST" action="{{ route('admin.orders.publish', $order) }}">
        @csrf
        <label>Book price ₦/kg
          <input type="number" step="0.01" min="1" max="{{ $order->price_per_kg }}" name="published_price_per_kg" value="{{ $order->price_per_kg }}" required>
        </label>
        <button class="btn">Publish</button>
      </form>
      <p class="queue-hint">Suppliers see the book price. The buyer still pays {{ naira($order->price_per_kg) }}/kg.</p>
      <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="queue-sheet-actions">@csrf<button class="text-btn queue-reject">Send back</button></form>
    @endif
  </div>
</dialog>
