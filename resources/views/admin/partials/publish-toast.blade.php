@php
  $publishToast = ($publishQueue ?? collect())->map(function ($order) {
      return [
          'id' => $order->id,
          'code' => $order->code,
          'commodity' => $order->commodity->name,
          'buyer' => $order->buyer->deskName(),
          'place' => trim(str($order->city)->title().($order->city ? ', ' : '').$order->state),
          'quantity' => rtrim(rtrim(number_format((float) $order->quantity, 2), '0'), '.').' t',
          'bid' => naira($order->price_per_kg).'/kg',
      ];
  })->values();
@endphp
@if ($publishToast->isNotEmpty())
  <aside class="order-toast" id="order-toast" hidden aria-live="polite">
    <button type="button" class="order-toast-close" id="order-toast-close" aria-label="Close">×</button>
    <p class="kicker" id="order-toast-kicker">Yet to publish</p>
    <strong id="order-toast-name"></strong>
    <p class="order-toast-meta" id="order-toast-meta"></p>
    <p class="order-toast-bid" id="order-toast-bid"></p>
    <a class="btn small" id="order-toast-link" href="{{ route('admin.home') }}">Review it</a>
  </aside>
  <script type="application/json" id="order-toast-data">@json($publishToast)</script>
  <script>
    (function () {
      const toast = document.getElementById('order-toast');
      const orders = JSON.parse(document.getElementById('order-toast-data').textContent);
      const key = 'agrifi-publish-seen';
      const seen = () => new Set(JSON.parse(sessionStorage.getItem(key) || '[]'));
      const remember = (id) => {
        const ids = seen();
        ids.add(String(id));
        sessionStorage.setItem(key, JSON.stringify([...ids]));
      };
      const pending = () => orders.filter((order) => !seen().has(String(order.id)));
      const show = () => {
        const waiting = pending();
        if (!waiting.length) {
          toast.hidden = true;
          return;
        }
        const order = waiting[0];
        document.getElementById('order-toast-kicker').textContent = waiting.length > 1
          ? waiting.length + ' yet to publish'
          : 'Yet to publish';
        document.getElementById('order-toast-name').textContent = order.commodity;
        document.getElementById('order-toast-meta').textContent = order.code + ' · ' + order.buyer + ' · ' + order.quantity + ' · ' + order.place;
        document.getElementById('order-toast-bid').textContent = order.bid + ' buyer bid';
        toast.hidden = false;
      };
      document.getElementById('order-toast-close').addEventListener('click', () => {
        const waiting = pending();
        if (waiting[0]) remember(waiting[0].id);
        show();
      });
      show();
    })();
  </script>
@endif
