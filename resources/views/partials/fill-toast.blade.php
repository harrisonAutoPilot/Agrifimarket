@php
  $fillToast = ($fillQueue ?? collect())->map(function ($order) {
      return [
          'key' => $order->id.'-'.$order->quantity_filled,
          'code' => $order->code,
          'commodity' => $order->commodity->name,
          'buyer' => $order->buyer->deskName(),
          'place' => trim(str($order->city)->title().($order->city ? ', ' : '').$order->state),
          'quantity' => rtrim(rtrim(number_format((float) $order->remaining(), 2), '0'), '.').' t',
          'bid' => naira($order->bookPrice()).'/kg',
          'url' => route('demands.accept', $order),
      ];
  })->values();
@endphp
@if ($fillToast->isNotEmpty())
  <aside class="order-toast fill-toast" id="fill-toast" hidden aria-live="polite">
    <button type="button" class="order-toast-close" id="fill-toast-close" aria-label="Close">×</button>
    <p class="kicker" id="fill-toast-kicker">Still open</p>
    <strong id="fill-toast-name"></strong>
    <p class="order-toast-meta" id="fill-toast-meta"></p>
    <p class="order-toast-bid" id="fill-toast-bid"></p>
    <a class="btn small" id="fill-toast-link" href="{{ route('demands.board') }}">View the order</a>
  </aside>
  <script type="application/json" id="fill-toast-data">@json($fillToast)</script>
  <script>
    (function () {
      const toast = document.getElementById('fill-toast');
      const orders = JSON.parse(document.getElementById('fill-toast-data').textContent);
      const key = 'agrifi-fill-seen';
      const seen = () => new Set(JSON.parse(sessionStorage.getItem(key) || '[]'));
      const remember = (id) => {
        const ids = seen();
        ids.add(String(id));
        sessionStorage.setItem(key, JSON.stringify([...ids]));
      };
      const pending = () => orders.filter((order) => !seen().has(String(order.key)));
      const show = () => {
        const waiting = pending();
        if (!waiting.length) {
          toast.hidden = true;
          return;
        }
        const order = waiting[0];
        document.getElementById('fill-toast-kicker').textContent = waiting.length > 1
          ? waiting.length + ' still open'
          : 'Still open';
        document.getElementById('fill-toast-name').textContent = order.commodity;
        document.getElementById('fill-toast-meta').textContent = order.code + ' · ' + order.buyer + ' · ' + order.quantity + ' · ' + order.place;
        document.getElementById('fill-toast-bid').textContent = order.bid;
        document.getElementById('fill-toast-link').href = order.url;
        toast.hidden = false;
      };
      document.getElementById('fill-toast-close').addEventListener('click', () => {
        const waiting = pending();
        if (waiting[0]) remember(waiting[0].key);
        show();
      });
      show();
    })();
  </script>
@endif
