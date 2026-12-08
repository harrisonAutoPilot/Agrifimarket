@extends('layouts.app')
@section('title', 'Queue')
@section('content')
  @php
    $waiting = $orderQueue->count() + $pendingUsers->count() + $pendingDocs->count() + $creditQueue->count() + $pendingListings->count() + $pendingTrucks->count() + $openDisputes->count();
  @endphp
  <header class="queue-head">
    <p class="kicker">Operator</p>
    <h1>Queue</h1>
    <p>{{ $waiting === 0 ? 'Nothing is waiting on the desk.' : $waiting.' '.str('item')->plural($waiting).' waiting for a decision.' }}</p>
  </header>
  <div class="queue-board">
    <section class="queue-lane queue-orders">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 6.5h14M5 12h14M5 17.5h9"/></svg></span>
        <h2>Buy orders</h2>
        <b class="queue-count">{{ $orderQueue->count() }}</b>
      </header>
      @forelse ($orderQueue as $order)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $order->commodity->name }}</strong>
              <p>{{ $order->code }} · {{ $order->buyer->deskName() }}</p>
            </div>
            <div class="queue-card-figure">
              <b>{{ naira($order->price_per_kg, 0) }}</b>
              <span>Buyer bid</span>
            </div>
          </div>
          <p class="queue-card-line">{{ rtrim(rtrim(number_format((float) $order->quantity, 2), '0'), '.') }} t · {{ str($order->city)->title() }}, {{ $order->state }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-order-{{ $order->id }}">View details</button>
          @include('admin.partials.order-sheet', ['order' => $order, 'sheetId' => 'queue-order-'.$order->id])
        </article>
      @empty
        <p class="queue-empty">No orders waiting for a price.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-desks">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 19.2c1.2-2.8 3.4-4.2 6.5-4.2s5.3 1.4 6.5 4.2"/></svg></span>
        <h2>Desks</h2>
        <b class="queue-count">{{ $pendingUsers->count() }}</b>
      </header>
      @forelse ($pendingUsers as $member)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $member->deskName() }}</strong>
              <p>{{ $member->deskName() === $member->name ? role_label($member->role) : $member->name.' · '.role_label($member->role) }}</p>
            </div>
            @include('partials.status', ['status' => $member->status, 'group' => 'user_statuses'])
          </div>
          <p class="queue-card-line">{{ trim(str($member->city)->title().($member->city ? ', ' : '').$member->state) ?: 'Place not set' }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-desk-{{ $member->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-desk-{{ $member->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Desk</p>
                  <h2>{{ $member->deskName() }}</h2>
                  <p class="meta">{{ role_label($member->role) }} · @include('partials.status', ['status' => $member->status, 'group' => 'user_statuses'])</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Person</span><strong>{{ $member->name }}</strong></div>
                <div><span>Account</span><strong>{{ config('marketplace.account_types.'.$member->account_type) ?? '—' }}</strong></div>
                <div><span>Email</span><strong>{{ $member->email }}</strong></div>
                <div><span>Phone</span><strong>{{ $member->phone ?: '—' }}</strong></div>
                <div><span>Place</span><strong>{{ trim(str($member->city)->title().($member->city ? ', ' : '').$member->state) ?: '—' }}</strong></div>
                <div><span>RC number</span><strong>{{ $member->rc_number ?: '—' }}</strong></div>
              </div>
              @if ($member->address)
                <p class="queue-note">{{ $member->address }}</p>
              @endif
              <div class="queue-sheet-actions">
                <form method="POST" action="{{ route('admin.users.update', $member) }}">
                  @csrf
                  <input type="hidden" name="status" value="approved">
                  <button class="btn small">Approve desk</button>
                </form>
                <a class="btn small secondary" href="{{ route('admin.users.show', $member) }}">Open the desk</a>
              </div>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">No desks waiting.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-docs">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 3.5h7.2L19 8.2V20.5H7z"/><path d="M14 3.8V8.4h4.4M9.2 12.2h6.2M9.2 15.6h4.4"/></svg></span>
        <h2>Documents</h2>
        <b class="queue-count">{{ $pendingDocs->count() }}</b>
      </header>
      @forelse ($pendingDocs as $document)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $document->user->deskName() }}</strong>
              <p>{{ config('marketplace.document_types.'.$document->type) }}</p>
            </div>
          </div>
          <p class="queue-card-line">{{ $document->original_name }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-doc-{{ $document->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-doc-{{ $document->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Document</p>
                  <h2>{{ config('marketplace.document_types.'.$document->type) }}</h2>
                  <p class="meta">{{ $document->user->deskName() }} · {{ $document->original_name }}</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Desk</span><strong>{{ $document->user->name }}</strong></div>
                <div><span>Role</span><strong>{{ role_label($document->user->role) }}</strong></div>
                <div><span>Sent</span><strong>{{ $document->created_at?->format('j M Y') }}</strong></div>
                <div><span>File</span><strong><a href="{{ asset('storage/'.$document->path) }}" target="_blank">Open the file</a></strong></div>
              </div>
              @if ($document->notes)
                <p class="queue-note">{{ $document->notes }}</p>
              @endif
              <form method="POST" action="{{ route('admin.documents', $document) }}" class="queue-sheet-actions">
                @csrf
                <button class="btn small" name="status" value="approved">Approve</button>
                <button class="text-btn queue-reject" name="status" value="rejected">Reject</button>
              </form>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">No documents waiting.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-credit">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><ellipse cx="12" cy="7" rx="6.2" ry="2.3"/><path d="M5.8 7v3.4c0 1.3 2.8 2.3 6.2 2.3s6.2-1 6.2-2.3V7"/><path d="M5.8 10.4v3.4c0 1.3 2.8 2.3 6.2 2.3s6.2-1 6.2-2.3v-3.4"/></svg></span>
        <h2>Input credit</h2>
        <b class="queue-count">{{ $creditQueue->count() }}</b>
      </header>
      @forelse ($creditQueue as $application)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $application->farmer->deskName() }}</strong>
              <p>{{ $application->bundle->name }}</p>
            </div>
            <div class="queue-card-figure">
              <b>{{ naira($application->financed_amount, 0) }}</b>
              <span>Financed</span>
            </div>
          </div>
          <p class="queue-card-line">Contribution {{ naira($application->contribution_amount, 0) }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-credit-{{ $application->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-credit-{{ $application->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Input credit</p>
                  <h2>{{ $application->bundle->name }}</h2>
                  <p class="meta">{{ $application->farmer->deskName() }} · {{ $application->bundle->season }}</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Farmer</span><strong>{{ $application->farmer->name }}</strong></div>
                <div><span>Place</span><strong>{{ trim(str($application->farmer->city)->title().($application->farmer->city ? ', ' : '').$application->farmer->state) ?: '—' }}</strong></div>
                <div><span>Bundle price</span><strong>{{ naira($application->bundle->price) }}</strong></div>
                <div><span>Coverage</span><strong>{{ rtrim(rtrim(number_format((float) $application->bundle->coverage_ha, 2), '0'), '.') }} ha</strong></div>
                <div><span>Contribution</span><strong>{{ naira($application->contribution_amount) }}</strong></div>
                <div><span>Financed</span><strong>{{ naira($application->financed_amount) }}</strong></div>
              </div>
              @if ($application->note)
                <p class="queue-note">{{ $application->note }}</p>
              @endif
              @if ($application->bundle->description)
                <p class="queue-note">{{ $application->bundle->description }}</p>
              @endif
              <form method="POST" action="{{ route('admin.credit', $application) }}" class="queue-sheet-actions">
                @csrf
                <button class="btn small">Approve contribution</button>
              </form>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">No applications waiting.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-shop">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 10.5 6.2 5h11.6L20 10.5"/><path d="M5 10.5h14V19H5z"/><path d="M10 19v-4.2h4V19"/></svg></span>
        <h2>Dealer listings</h2>
        <b class="queue-count">{{ $pendingListings->count() }}</b>
      </header>
      @forelse ($pendingListings as $listing)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $listing->name }}</strong>
              <p>{{ $listing->dealer->deskName() }}</p>
            </div>
            <div class="queue-card-figure">
              <b>{{ naira($listing->price, 0) }}</b>
              <span>per {{ $listing->unit }}</span>
            </div>
          </div>
          <p class="queue-card-line">{{ rtrim(rtrim(number_format((float) $listing->stock, 2), '0'), '.') }} {{ (float) $listing->stock == 1 ? $listing->unit : str($listing->unit)->plural() }} · {{ str($listing->city)->title() }}{{ $listing->city ? ', ' : '' }}{{ $listing->state }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-listing-{{ $listing->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-listing-{{ $listing->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Dealer listing</p>
                  <h2>{{ $listing->name }}</h2>
                  <p class="meta">{{ $listing->dealer->deskName() }} · {{ $listing->category }}</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Price</span><strong>{{ naira($listing->price) }} / {{ $listing->unit }}</strong></div>
                <div><span>Stock</span><strong>{{ rtrim(rtrim(number_format((float) $listing->stock, 2), '0'), '.') }} {{ (float) $listing->stock == 1 ? $listing->unit : str($listing->unit)->plural() }}</strong></div>
                <div><span>Brand</span><strong>{{ $listing->brand ?: '—' }}</strong></div>
                <div><span>Place</span><strong>{{ trim(str($listing->city)->title().($listing->city ? ', ' : '').$listing->state) ?: '—' }}</strong></div>
                <div><span>Dealer</span><strong>{{ $listing->dealer->name }}</strong></div>
                <div><span>Contact</span><strong>{{ $listing->dealer->phone ?: $listing->dealer->email }}</strong></div>
              </div>
              @if ($listing->specifications)
                <p class="queue-note">{{ $listing->specifications }}</p>
              @endif
              @if ($listing->description)
                <p class="queue-note">{{ $listing->description }}</p>
              @endif
              <form method="POST" action="{{ route('admin.listings', $listing) }}" class="queue-sheet-actions">
                @csrf
                <button class="btn small" name="status" value="active">Publish</button>
                <button class="text-btn queue-reject" name="status" value="rejected">Reject</button>
              </form>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">Shop queue is clear.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-trucks">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 7.5h11v8H3zM14 11h4.2L21 14.2V15.5h-7"/><circle cx="7" cy="17.2" r="1.5"/><circle cx="17.2" cy="17.2" r="1.5"/></svg></span>
        <h2>Trucks</h2>
        <b class="queue-count">{{ $pendingTrucks->count() }}</b>
      </header>
      @forelse ($pendingTrucks as $truck)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $truck->registration_number }}</strong>
              <p>{{ $truck->owner->deskName() }}</p>
            </div>
            <div class="queue-card-figure">
              <b>{{ rtrim(rtrim(number_format((float) $truck->capacity_tonnes, 2), '0'), '.') }} t</b>
              <span>Capacity</span>
            </div>
          </div>
          <p class="queue-card-line">{{ $truck->route_zone }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-truck-{{ $truck->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-truck-{{ $truck->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Truck</p>
                  <h2>{{ $truck->registration_number }}</h2>
                  <p class="meta">{{ $truck->owner->deskName() }} · {{ $truck->route_zone }}</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Capacity</span><strong>{{ tonnes($truck->capacity_tonnes) }}</strong></div>
                <div><span>Route</span><strong>{{ $truck->route_zone }}</strong></div>
                <div><span>Driver</span><strong>{{ $truck->driver_name ?: '—' }}</strong></div>
                <div><span>Driver phone</span><strong>{{ $truck->driver_phone ?: '—' }}</strong></div>
                <div><span>Haulier</span><strong>{{ $truck->owner->name }}</strong></div>
                <div><span>Contact</span><strong>{{ $truck->owner->phone ?: $truck->owner->email }}</strong></div>
              </div>
              <form method="POST" action="{{ route('admin.trucks', $truck) }}" class="queue-sheet-actions">
                @csrf
                <button class="btn small" name="status" value="verified">Verify</button>
                <button class="text-btn queue-reject" name="status" value="rejected">Reject</button>
              </form>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">No trucks waiting.</p>
      @endforelse
    </section>

    <section class="queue-lane queue-disputes">
      <header>
        <span class="queue-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 4.2 4.2 18.2h15.6z"/><path d="M12 9.4v4.2M12 16.4h.01"/></svg></span>
        <h2>Disputes</h2>
        <b class="queue-count">{{ $openDisputes->count() }}</b>
      </header>
      @forelse ($openDisputes as $dispute)
        <article class="queue-card">
          <div class="queue-card-top">
            <div>
              <strong>{{ $dispute->trade->code }}</strong>
              <p>{{ $dispute->raiser->deskName() }}</p>
            </div>
          </div>
          <p class="queue-card-line">{{ $dispute->reason }}</p>
          <button type="button" class="btn small secondary queue-view" data-queue-open="queue-dispute-{{ $dispute->id }}">View details</button>
          <dialog class="queue-sheet" id="queue-dispute-{{ $dispute->id }}">
            <div class="queue-sheet-body">
              <div class="queue-sheet-bar">
                <div>
                  <p class="kicker">Dispute</p>
                  <h2>{{ $dispute->trade->code }}</h2>
                  <p class="meta">{{ $dispute->raiser->deskName() }} · @include('partials.status', ['status' => $dispute->status, 'group' => 'trade_statuses'])</p>
                </div>
                <form method="dialog" class="queue-sheet-close"><button aria-label="Close">×</button></form>
              </div>
              <div class="queue-facts">
                <div><span>Raised by</span><strong>{{ $dispute->raiser->name }}</strong></div>
                <div><span>Role</span><strong>{{ role_label($dispute->raiser->role) }}</strong></div>
                <div><span>Opened</span><strong>{{ $dispute->created_at?->format('j M Y') }}</strong></div>
                <div><span>Trade</span><strong>{{ status_label('trade_statuses', $dispute->trade->status) }}</strong></div>
              </div>
              <p class="queue-note">{{ $dispute->reason }}</p>
              <div class="queue-sheet-actions">
                <a class="btn small" href="{{ route('trades.show', $dispute->trade) }}">Open the trade</a>
              </div>
            </div>
          </dialog>
        </article>
      @empty
        <p class="queue-empty">No open disputes.</p>
      @endforelse
    </section>
  </div>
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
