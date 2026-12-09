<dialog class="queue-sheet fill-confirm" id="fill-confirm">
  <div class="queue-sheet-body">
    <p class="kicker">Confirm delivery</p>
    <h2>Can you deliver this quantity?</h2>
    <p class="fill-confirm-qty" id="fill-confirm-qty"></p>
    <p id="fill-confirm-detail"></p>
    <p class="queue-hint" id="fill-confirm-left"></p>
    <div class="queue-sheet-actions">
      <button type="button" class="btn" id="fill-confirm-yes">Yes, I can deliver this</button>
      <button type="button" class="btn secondary" id="fill-confirm-no">Go back</button>
    </div>
  </div>
</dialog>
<script>
  (function () {
    const dialog = document.getElementById('fill-confirm');
    if (!dialog) return;
    let pending = null;
    const tonnes = (amount) => Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' t';
    const naira = (amount) => '₦' + Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.querySelectorAll('form.fill-commit').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed === '1') return;
        event.preventDefault();
        if (!form.reportValidity()) return;
        const qty = Number(form.quantity.value);
        const open = Number(form.dataset.open);
        const left = open - qty;
        document.getElementById('fill-confirm-qty').textContent = tonnes(qty);
        document.getElementById('fill-confirm-detail').textContent = form.dataset.crop + ' at ' + naira(form.price_per_kg.value) + '/kg.';
        document.getElementById('fill-confirm-left').textContent = left <= 0.001
          ? 'This takes the whole lot. Nothing stays open.'
          : tonnes(left) + ' stays open for another desk.';
        document.getElementById('fill-confirm-yes').textContent = 'Yes, I can deliver ' + tonnes(qty);
        pending = form;
        dialog.showModal();
      });
    });
    document.getElementById('fill-confirm-yes').addEventListener('click', () => {
      const form = pending;
      if (!form) return;
      pending = null;
      form.dataset.confirmed = '1';
      dialog.close();
      form.requestSubmit();
    });
    document.getElementById('fill-confirm-no').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { pending = null; });
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });
  })();
</script>
