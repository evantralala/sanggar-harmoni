@extends('admin.layout')
@section('title', __('Denah'))

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')
  <div class="page-head">
    <h1 class="page-title"><em>{{ __('Denah') }}</em></h1>
    <button type="button" class="btn primary" onclick="document.getElementById('newVenue').showModal()">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      {{ __('Denah baru') }}
    </button>
  </div>

  <div class="events">
    @forelse ($venues as $v)
      @php
        $layout = $v->grid();
        $counts = \App\Support\Seating::countByCategory($layout);
      @endphp
      <article class="event">
        <a class="ev-swatch venue-swatch" href="{{ route('admin.venues.edit', $v) }}" aria-hidden="true" tabindex="-1">
          <svg viewBox="0 0 24 24"><path d="M5 9h14M5 13h14M5 17h14M7 6h10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 2.4"/></svg>
        </a>
        <div class="ev-info">
          <div class="ev-title"><a href="{{ route('admin.venues.edit', $v) }}"><strong>{{ $v->name }}</strong></a></div>
          <p class="ev-meta">
            <span>{{ array_sum($counts) }} {{ __('kursi') }}</span>
            @foreach ($layout['categories'] as $c)
              @if ($counts[$c['key']] ?? 0)<span class="cat-dot" style="--c: {{ $c['color'] }}">{{ $c['label'] }} {{ $counts[$c['key']] }}</span>@endif
            @endforeach
          </p>
        </div>
        <div class="ev-actions">
          <a class="btn small primary" href="{{ route('admin.venues.edit', $v) }}">{{ __('Edit') }}</a>
          <details class="more">
            <summary class="btn small ghost" aria-label="{{ __('Lainnya') }}">•••</summary>
            <div class="more-menu">
              <form method="POST" action="{{ route('admin.venues.duplicate', $v) }}">@csrf<button type="submit">{{ __('Duplikat') }}</button></form>
              <form method="POST" action="{{ route('admin.venues.destroy', $v) }}" onsubmit="return confirm({{ Js::from(__('Hapus denah :name? Event yang sudah memakai denah ini tidak terpengaruh.', ['name' => $v->name])) }})">
                @csrf<button type="submit" class="danger">{{ __('Hapus') }}</button>
              </form>
            </div>
          </details>
        </div>
      </article>
    @empty
      <p class="empty">{{ __('Belum ada denah.') }}</p>
    @endforelse
  </div>

  <dialog id="newVenue" class="dialog" onclick="if (event.target === this) this.close()">
    <form class="card" method="POST" action="{{ route('admin.venues.store') }}">
      @csrf
      <h3>{{ __('Denah baru') }}</h3>
      <label class="field"><span>{{ __('Nama') }}</span><input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="{{ __('mis. Gedung Serbaguna Harmoni') }}"></label>
      <div class="dialog-actions">
        <button class="btn ghost" type="button" onclick="this.closest('dialog').close()">{{ __('Batal') }}</button>
        <button class="btn primary" type="submit">{{ __('Buat') }}</button>
      </div>
    </form>
  </dialog>
  <script>
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
  @if ($errors->has('name'))<script>document.getElementById('newVenue').showModal()</script>@endif
</main>
@endsection
