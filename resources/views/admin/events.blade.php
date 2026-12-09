@extends('admin.layout')
@section('title', 'Event')

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')
  <div class="page-head">
    <h1 class="page-title"><em>Event</em></h1>
    <div class="head-actions">
      <button type="button" class="btn ghost" onclick="document.getElementById('qrDialog').showModal()">QR code</button>
      <button type="button" class="btn primary" onclick="document.getElementById('newEvent').showModal()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        Event baru
      </button>
    </div>
  </div>

  <div class="events">
    @forelse ($events as $ev)
      @php  $c = $ev->content(); $m = $c['meta']; $unpub = $ev->is_live && $ev->hasUnpublished(); @endphp
      <article class="event {{ $ev->is_live ? 'is-live' : '' }}" style="--ev-bg: {{ $c['theme']['bg'] }}; --ev-accent: {{ $c['theme']['accent'] }}">
        <a class="ev-swatch" href="{{ route('admin.edit', $ev) }}" aria-hidden="true" tabindex="-1">
          @include('partials.ornament', ['key' => $c['theme']['ornament'], 'place' => 'glyph', 'img' => $c['theme']['ornamentImage']])
        </a>
        <div class="ev-info">
          <div class="ev-title">
            <a href="{{ route('admin.edit', $ev) }}"><strong>{{ $ev->label() }}</strong></a>
            @if ($ev->is_live)<span class="badge live">Tayang</span>@else<span class="badge">Draft</span>@endif
          </div>
          <p class="ev-meta">
            @if ($m['date'])<span>{{ $m['date'] }}</span>@endif
            @if ($m['venue'])<span>{{ $m['venue'] }}</span>@endif
            <span class="faint">Diubah {{ $ev->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H.i') }}</span>
          </p>
          @if ($unpub)<p class="ev-note">Ada perubahan yang belum tayang</p>@endif
        </div>
        <div class="ev-actions">
          <a class="btn small primary" href="{{ route('admin.edit', $ev) }}">Edit</a>
          <a class="btn small ghost" href="{{ route('admin.preview', $ev) }}" target="_blank" rel="noopener">Pratinjau</a>
          @if (!$ev->is_live || $unpub)
            <form method="POST" action="{{ route('admin.publish', $ev) }}" onsubmit="return confirm('{{ $ev->is_live ? 'Tayangkan perubahan terbaru?' : 'Tayangkan event ini? Event yang sedang tayang akan diganti.' }}')">
              @csrf<button class="btn small ghost" type="submit">Tayangkan</button>
            </form>
          @endif
          <details class="more">
            <summary class="btn small ghost" aria-label="Lainnya">•••</summary>
            <div class="more-menu">
              <a href="{{ route('admin.tickets', $ev) }}">Tiket &amp; pesanan</a>
              @if ($ev->ticketConfig()['enabled'])<a href="{{ route('admin.checkin', $ev) }}">Check-in</a>@endif
              <form method="POST" action="{{ route('admin.events.store') }}">
                @csrf
                <input type="hidden" name="name" value="Salinan {{ \Illuminate\Support\Str::limit($ev->label(), 100, '') }}">
                <input type="hidden" name="from" value="{{ $ev->id }}">
                <button type="submit">Duplikat</button>
              </form>
              @if ($ev->is_live)
                <form method="POST" action="{{ route('admin.unpublish', $ev) }}" onsubmit="return confirm('Hentikan tayang? Website akan menampilkan Segera hadir.')">
                  @csrf<button type="submit">Hentikan tayang</button>
                </form>
              @endif
              @unless ($ev->is_live)
                <form method="POST" action="{{ route('admin.destroy', $ev) }}" onsubmit="return confirm('Hapus event {{ addslashes($ev->label()) }}? Tidak bisa dibatalkan.')">
                  @csrf<button type="submit" class="danger">Hapus</button>
                </form>
              @endunless
            </div>
          </details>
        </div>
      </article>
    @empty
      <p class="empty">Belum ada event.</p>
    @endforelse
  </div>

  <dialog id="newEvent" class="dialog" onclick="if (event.target === this) this.close()">
    <form class="card" method="POST" action="{{ route('admin.events.store') }}">
      @csrf
      <h3>Event baru</h3>
      <label class="field"><span>Nama</span><input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="mis. Konser Lebaran 2027"></label>
      <label class="field"><span>Mulai dari</span>
        <select name="from">
          <option value="blank">Kosong</option>
          <optgroup label="Template">
            @foreach (\App\Support\ConcertDefaults::TEMPLATES as $key => $label)<option value="tpl:{{ $key }}" @selected(old('from') === 'tpl:' . $key)>{{ $label }}</option>@endforeach
          </optgroup>
          @php $copyable = $events->reject(fn ($ev) => str_starts_with($ev->label(), 'Template: ')); @endphp
          @if ($copyable->isNotEmpty())
            <optgroup label="Salin event">
              @foreach ($copyable as $ev)<option value="{{ $ev->id }}" @selected(old('from') == $ev->id)>{{ $ev->label() }}</option>@endforeach
            </optgroup>
          @endif
        </select>
      </label>
      <div class="dialog-actions">
        <button class="btn ghost" type="button" onclick="this.closest('dialog').close()">Batal</button>
        <button class="btn primary" type="submit">Buat</button>
      </div>
    </form>
  </dialog>
  <dialog id="qrDialog" class="dialog" onclick="if (event.target === this) this.close()">
    <div class="card qr-card">
      <h3>QR code</h3>
      <img src="{{ route('admin.qr', 'svg') }}" alt="QR code {{ url('/') }}" width="220" height="220" loading="lazy">
      <p class="muted small">{{ url('/') }}</p>
      <div class="dialog-actions">
        <a class="btn ghost" href="{{ route('admin.qr', 'svg') }}?unduh=1">Unduh SVG</a>
        <a class="btn primary" href="{{ route('admin.qr', 'png') }}">Unduh PNG</a>
      </div>
    </div>
  </dialog>
  <script>
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
  @if ($errors->has('name'))
    <script>document.getElementById('newEvent').showModal()</script>
  @endif
</main>
@endsection
