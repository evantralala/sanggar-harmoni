@extends('admin.layout')
@section('title', __('Event'))

@push('head')
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::presetFontsUrl() }}">
@endpush

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')
  <div class="page-head">
    <h1 class="page-title"><em>{{ __('Event') }}</em></h1>
    <div class="head-actions">
      <a class="btn ghost" href="{{ route('admin.popup') }}">{{ __('Iklan pop-up') }}</a>
      <button type="button" class="btn ghost" onclick="document.getElementById('qrDialog').showModal()">{{ __('QR code') }}</button>
      <button type="button" class="btn primary" onclick="document.getElementById('newEvent').showModal()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        {{ __('Event baru') }}
      </button>
    </div>
  </div>

  <div class="events">
    @forelse ($events as $ev)
      @php  $c = \App\Support\ConcertDefaults::display($ev->content()); $m = $c['meta']; $unpub = $ev->is_live && $ev->hasUnpublished(); @endphp
      <article class="event {{ $ev->is_live ? 'is-live' : '' }}" style="--ev-bg: {{ $c['theme']['bg'] }}; --ev-accent: {{ $c['theme']['accent'] }}">
        <a class="ev-swatch" href="{{ route('admin.edit', $ev) }}" aria-hidden="true" tabindex="-1">
          @include('partials.ornament', ['key' => $c['theme']['ornament'], 'place' => 'glyph', 'img' => $c['theme']['ornamentImage']])
        </a>
        <div class="ev-info">
          <div class="ev-title">
            <a href="{{ route('admin.edit', $ev) }}"><strong>{{ $ev->label() }}</strong></a>
            @if ($ev->is_live)<span class="badge live">{{ __('Tayang') }}</span>@else<span class="badge">{{ __('Draft') }}</span>@endif
          </div>
          <p class="ev-meta">
            @if ($m['date'])<span>{{ $m['date'] }}</span>@endif
            @if ($m['venue'])<span>{{ $m['venue'] }}</span>@endif
            <span class="faint">{{ __('Diubah') }} {{ $ev->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H.i') }}</span>
          </p>
          @if ($unpub)<p class="ev-note">{{ __('Ada perubahan yang belum tayang') }}</p>@endif
        </div>
        <div class="ev-actions">
          <a class="btn small primary" href="{{ route('admin.edit', $ev) }}">{{ __('Edit') }}</a>
          <a class="btn small ghost" href="{{ route('admin.preview', $ev) }}" target="_blank" rel="noopener">{{ __('Pratinjau') }}</a>
          @if (!$ev->is_live || $unpub)
            <form method="POST" action="{{ route('admin.publish', $ev) }}" onsubmit="return confirm({{ Js::from($ev->is_live ? __('Tayangkan perubahan terbaru?') : __('Tayangkan event ini? Event yang sedang tayang akan diganti.')) }})">
              @csrf<button class="btn small ghost" type="submit">{{ __('Tayangkan') }}</button>
            </form>
          @endif
          <details class="more">
            <summary class="btn small ghost" aria-label="{{ __('Lainnya') }}">•••</summary>
            <div class="more-menu">
              <a href="{{ route('admin.tickets', $ev) }}">{{ __('Tiket & pesanan') }}</a>
              @if ($ev->ticketConfig()['enabled'])<a href="{{ route('admin.checkin', $ev) }}">{{ __('Check-in') }}</a>@endif
              <form method="POST" action="{{ route('admin.events.store') }}">
                @csrf
                <input type="hidden" name="name" value="Salinan {{ \Illuminate\Support\Str::limit($ev->label(), 100, '') }}">
                <input type="hidden" name="from" value="{{ $ev->id }}">
                <button type="submit">{{ __('Duplikat') }}</button>
              </form>
              @if ($ev->is_live)
                <form method="POST" action="{{ route('admin.unpublish', $ev) }}" onsubmit="return confirm({{ Js::from(__('Hentikan tayang? Website akan menampilkan Segera hadir.')) }})">
                  @csrf<button type="submit">{{ __('Hentikan tayang') }}</button>
                </form>
              @endif
              @unless ($ev->is_live)
                <form method="POST" action="{{ route('admin.destroy', $ev) }}" onsubmit="return confirm({{ Js::from(__('Hapus event :name? Tidak bisa dibatalkan.', ['name' => $ev->label()])) }})">
                  @csrf<button type="submit" class="danger">{{ __('Hapus') }}</button>
                </form>
              @endunless
            </div>
          </details>
        </div>
      </article>
    @empty
      <p class="empty">{{ __('Belum ada event.') }}</p>
    @endforelse
  </div>

  <dialog id="newEvent" class="dialog" onclick="if (event.target === this) this.close()">
    <form class="card" method="POST" action="{{ route('admin.events.store') }}">
      @csrf
      <h3>{{ __('Event baru') }}</h3>
      <label class="field"><span>{{ __('Nama') }}</span><input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="{{ __('mis. Konser Lebaran 2027') }}"></label>
      @php
        $copyable = $events->reject(fn ($ev) => str_starts_with($ev->label(), 'Template: '));
        $picked = (string) old('from', 'blank');
      @endphp
      @php $pickedType = old('type', 'seated') === 'festival' ? 'festival' : 'seated'; @endphp
      <div class="field">
        <span>{{ __('Jenis event') }}</span>
        <div class="type-seg" id="newType">
          <label class="{{ $pickedType === 'seated' ? 'on' : '' }}"><input type="radio" name="type" value="seated" @checked($pickedType === 'seated')><b>{{ __('Konser') }}</b><small>{{ __('Pilih kursi di denah') }}</small></label>
          <label class="{{ $pickedType === 'festival' ? 'on' : '' }}"><input type="radio" name="type" value="festival" @checked($pickedType === 'festival')><b>{{ __('Festival') }}</b><small>{{ __('Berdiri, tanpa denah') }}</small></label>
        </div>
      </div>
      <fieldset class="field pick-from">
        <legend>{{ __('Mulai dari') }}</legend>
        <div class="mgrid-dialog">
          <div class="mgrid">
            <label class="mcard">
              <input class="sr-only" type="radio" name="from" value="blank" @checked($picked === 'blank')>
              <span class="mblank" aria-hidden="true">+</span>
              <span class="lb"><span>{{ __('Kosong') }}</span></span>
            </label>
            @foreach (\App\Support\ConcertDefaults::TEMPLATES as $key => $label)
              @php $td = \App\Support\ConcertDefaults::template($key); @endphp
              <label class="mcard">
                <input class="sr-only" type="radio" name="from" value="tpl:{{ $key }}" data-type="{{ (\App\Support\ConcertDefaults::templateTickets($key)['type'] ?? 'seated') }}" @checked($picked === 'tpl:' . $key)>
                @include('admin.partials.mini-theme', ['t' => $td['theme'], 'title' => $td['meta']['title'], 'accent' => $td['meta']['titleAccent'], 'label' => __($label)])
              </label>
            @endforeach
          </div>
          @if ($copyable->isNotEmpty())
            <p class="preset-group">{{ __('Salin event') }}</p>
            <div class="mgrid">
              @foreach ($copyable as $ev)
                @php $cd = $ev->content(); @endphp
                <label class="mcard">
                  <input class="sr-only" type="radio" name="from" value="{{ $ev->id }}" @checked($picked === (string) $ev->id)>
                  @include('admin.partials.mini-theme', ['t' => $cd['theme'], 'title' => $cd['meta']['title'], 'accent' => $cd['meta']['titleAccent'], 'label' => $ev->label(), 'small' => $ev->is_live ? __('Tayang') : ''])
                </label>
              @endforeach
            </div>
          @endif
        </div>
      </fieldset>
      <div class="dialog-actions">
        <button class="btn ghost" type="button" onclick="this.closest('dialog').close()">{{ __('Batal') }}</button>
        <button class="btn primary" type="submit">{{ __('Buat') }}</button>
      </div>
    </form>
  </dialog>
  <dialog id="qrDialog" class="dialog" onclick="if (event.target === this) this.close()">
    <div class="card qr-card">
      <h3>{{ __('QR code') }}</h3>
      <img src="{{ route('admin.qr', 'svg') }}" alt="QR code {{ url('/') }}" width="220" height="220" loading="lazy">
      <p class="muted small">{{ url('/') }}</p>
      <div class="dialog-actions">
        <a class="btn ghost" href="{{ route('admin.qr', 'svg') }}?unduh=1">{{ __('Unduh SVG') }}</a>
        <a class="btn primary" href="{{ route('admin.qr', 'png') }}">{{ __('Unduh PNG') }}</a>
      </div>
    </div>
  </dialog>
  <script>
    (function () {
      var seg = document.getElementById('newType');
      if (!seg) return;
      var sync = function () { seg.querySelectorAll('label').forEach(function (l) { l.classList.toggle('on', l.querySelector('input').checked); }); };
      seg.addEventListener('change', sync);
      document.querySelectorAll('#newEvent input[name="from"]').forEach(function (r) {
        r.addEventListener('change', function () {
          var t = r.dataset.type || 'seated';
          var box = seg.querySelector('input[value="' + t + '"]');
          if (box) { box.checked = true; sync(); }
        });
      });
    })();
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
  @if ($errors->has('name'))
    <script>document.getElementById('newEvent').showModal()</script>
  @endif
</main>
@endsection
