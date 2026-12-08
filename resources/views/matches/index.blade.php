@extends('layouts.app')
@section('title', 'Matches')
@section('content')
  <header class="queue-head">
    <p class="kicker">Matches</p>
    <h1>Suggested pairs</h1>
    <p>Same commodity, scored on price, state, moisture, and purity.</p>
  </header>

  @if ($matches->isEmpty())
    <section class="panel">
      <p class="meta">No open matches. List supply or post an order and the desk will look again.</p>
    </section>
  @else
    <div class="match-grid">
      @foreach ($matches as $match)
        @php
          $crop = strtolower($match->supply->commodity->name);
          $tone = str_contains($crop, 'maize') ? 'maize'
            : (str_contains($crop, 'soy') ? 'soy'
            : (str_contains($crop, 'sesame') ? 'sesame'
            : (str_contains($crop, 'rice') ? 'rice'
            : (str_contains($crop, 'hibiscus') ? 'hibiscus'
            : (str_contains($crop, 'millet') ? 'millet'
            : (str_contains($crop, 'groundnut') || str_contains($crop, 'cowpea') ? 'nut' : 'grain'))))));
          $viewerIsBuyer = auth()->id() === $match->demand->user_id;
          $shownBid = $viewerIsBuyer ? $match->demand->price_per_kg : $match->demand->bookPrice();
        @endphp
        <article class="match-card tone-{{ $tone }}">
          <header class="match-top">
            <div class="match-crop" aria-hidden="true">@include('partials.crop', ['tone' => $tone])</div>
            <div>
              <h2>{{ $match->supply->commodity->name }}</h2>
              <p class="meta">{{ $match->supply->code }} → {{ $match->demand->code }}</p>
            </div>
            <p class="match-score"><b>{{ $match->score }}</b><small>Score</small></p>
          </header>
          <div class="match-sides">
            <div>
              <span>Offer</span>
              <strong>{{ tonnes($match->supply->quantity) }}</strong>
              <p>{{ naira($match->supply->price_per_kg, 0) }}/kg · {{ $match->supply->state }}</p>
              <p class="meta">{{ $match->supply->owner->deskName() }}</p>
            </div>
            <div>
              <span>Bid</span>
              <strong>{{ naira($shownBid, 0) }}/kg</strong>
              <p>{{ $match->demand->state }}</p>
              <p class="meta">{{ $match->demand->buyer->deskName() }}@if (! $viewerIsBuyer && $match->demand->published_price_per_kg) · bid {{ naira($match->demand->price_per_kg, 0) }}@endif</p>
            </div>
          </div>
          @if ($match->reasons)
            <ul class="match-reasons">
              @foreach ($match->reasons as $reason)
                <li>{{ $reason }}</li>
              @endforeach
            </ul>
          @endif
          <div class="match-actions">
            <form method="POST" action="{{ route('matches.agree', $match) }}">@csrf<button class="btn small">Agree trade</button></form>
            <form method="POST" action="{{ route('matches.dismiss', $match) }}">@csrf<button class="text-btn">Dismiss</button></form>
          </div>
        </article>
      @endforeach
    </div>
    {{ $matches->links() }}
  @endif
@endsection
