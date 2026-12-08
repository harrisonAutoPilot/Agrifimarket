@extends('layouts.app')
@section('title', 'Alerts')
@section('content')
  <header class="queue-head">
    <p class="kicker">Desk</p>
    <h1>Alerts</h1>
    <p>{{ $unread === 0 ? 'You are caught up.' : $unread.' still unread.' }}</p>
  </header>

  @if ($alerts->isEmpty())
    <section class="panel">
      <p class="meta">Nothing has come in yet. Trade moves and desk updates land here.</p>
    </section>
  @else
    <ol class="alert-list">
      @foreach ($alerts as $alert)
        @php
          $title = strtolower($alert->title);
          $tone = match (true) {
              str_contains($title, 'payment') || str_contains($title, 'settled') || str_contains($title, 'credit') => 'pay',
              str_contains($title, 'quality') => 'quality',
              str_contains($title, 'closed') => 'closed',
              str_contains($title, 'desk') || str_contains($title, 'document') || str_contains($title, 'dispute') => 'desk',
              str_contains($title, 'cover') || str_contains($title, 'policy') => 'cover',
              default => 'trade',
          };
        @endphp
        <li @class(['alert-row', 'is-unread' => ! $alert->read_at, 'alert-'.$tone])>
          <span class="alert-mark" aria-hidden="true">
            @if ($tone === 'pay')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><ellipse cx="12" cy="7" rx="6.2" ry="2.3"/><path d="M5.8 7v3.4c0 1.3 2.8 2.3 6.2 2.3s6.2-1 6.2-2.3V7"/><path d="M5.8 10.4v3.4c0 1.3 2.8 2.3 6.2 2.3s6.2-1 6.2-2.3v-3.4"/></svg>
            @elseif ($tone === 'quality')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="11" cy="11" r="5.2"/><path d="m15 15 4 4"/></svg>
            @elseif ($tone === 'closed')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6.5 12.2 10 15.6 17.5 8"/></svg>
            @elseif ($tone === 'desk')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 3.5h7.2L19 8.2V20.5H7z"/><path d="M14 3.8V8.4h4.4"/></svg>
            @elseif ($tone === 'cover')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3.5 5.5 6.2v5.2c0 4.2 2.7 6.8 6.5 8.6 3.8-1.8 6.5-4.4 6.5-8.6V6.2z"/></svg>
            @else
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 16.5h10.2l2.2-4.2H8.2z"/><circle cx="8" cy="18.2" r="1.3"/><circle cx="14.2" cy="18.2" r="1.3"/><path d="M16.4 12.3h3.2l1.6 2.6h-2.2"/></svg>
            @endif
          </span>
          <div class="alert-copy">
            <strong>{{ $alert->title }}</strong>
            <p>{{ $alert->body }}</p>
          </div>
          <div class="alert-side">
            <time datetime="{{ $alert->created_at->toIso8601String() }}">{{ $alert->created_at->diffForHumans() }}</time>
            @if ($alert->url)
              <form method="POST" action="{{ route('notifications.read', $alert) }}">@csrf<button class="text-btn alert-open">Open</button></form>
            @elseif (! $alert->read_at)
              <form method="POST" action="{{ route('notifications.read', $alert) }}">@csrf<button class="text-btn alert-open">Mark read</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ol>
    {{ $alerts->links() }}
  @endif
@endsection
