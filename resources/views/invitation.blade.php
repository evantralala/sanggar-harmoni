@php
    $m = $data['meta'];
    $h = $data['hero'];
    $poster = $h['poster'] ?: null;
    $orn = $theme['ornament'];
    $ornOn = $orn !== 'none' && $theme['ornamentStrength'] > 0;
    $patterns = ['natal', 'lebaran', 'jepang', 'paskah', 'imlek'];
    $bodyClass = trim((\App\Support\ConcertDefaults::isLight($theme['bg']) ? 'light ' : '') . ($theme['grain'] ? 'grain ' : '') . ($ornOn ? '' : 'no-orn ') . ($ornOn && in_array($orn, $patterns, true) ? 'pat-' . $orn : ''));
    $brand = $m['brandName'] ?: config('app.name');
    $eventTitle = trim($ev['title'] . ' ' . $ev['accent']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $theme['bg'] }}">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ trim($inv['title'] . ' ' . $eventTitle) ?: $brand }}</title>
  <meta property="og:title" content="{{ trim($inv['title'] . ' ' . $eventTitle) }}">
  <meta property="og:description" content="{{ trim($inv['greeting'] . ' ' . $guest->name) }}">
  @if ($poster)<meta property="og:image" content="{{ url($poster) }}">@endif
  @if ($m['favicon'])
    <link rel="icon" href="{{ $m['favicon'] }}">
  @else
    <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($theme)) }}">
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="{{ $fontsUrl }}">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
  <style>
    :root {
      --bg: {{ $theme['bg'] }};
      --bg-soft: {{ $theme['bgSoft'] }};
      --card: {{ $theme['card'] }};
      --ink: {{ $theme['ink'] }};
      --gold: {{ $theme['accent'] }};
      --font: "{{ $theme['headingFont'] }}", system-ui, sans-serif;
      --text: "{{ $theme['bodyFont'] }}", Georgia, serif;
      --serif: "{{ $theme['accentFont'] }}", Georgia, serif;
      --orn: {{ $theme['ornamentStrength'] / 100 }};
      @unless (\App\Support\ConcertDefaults::isLight($theme['accent']))--on-gold: #ffffff;@endunless
    }
  </style>
</head>
<body class="{{ $bodyClass }}">
  <header class="topbar inv-top">
    <span class="brand">
      @if ($m['logo'])
        <img src="{{ $m['logo'] }}" alt="{{ $brand }}">
      @else
        <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/><circle cx="12" cy="22.3" r="1.1" fill="currentColor"/></svg>
        <span>{{ $brand }}</span>
      @endif
    </span>
    @include('partials.lang-switch')
  </header>

  <section class="hero inv-hero">
    <div class="hero-media" aria-hidden="true" @if ($poster) style="background-image:url('{{ $poster }}')" @endif></div>
    <div class="hero-glow" aria-hidden="true"></div>
    <div class="hero-shade" aria-hidden="true"></div>
    @if ($ornOn)
      @include('partials.ornament', ['key' => $orn, 'place' => 'top', 'uid' => 'h', 'img' => $theme['ornamentImage']])
      @include('partials.ornament', ['key' => $orn, 'place' => 'bottom', 'uid' => 'h'])
    @endif

    <div class="hero-inner wrap inv">
      @if ($inv['greeting'] !== '')<p class="eyebrow">{{ $inv['greeting'] }}</p>@endif
      <h1 class="inv-name">{{ $guest->name }}</h1>
      @include('partials.ornament', ['key' => $ornOn ? $orn : 'none', 'place' => 'glyph', 'img' => $theme['ornamentImage']])
      @if ($inv['title'] !== '')<h2 class="inv-title">{{ $inv['title'] }}</h2>@endif
      @if ($inv['body'] !== '')<div class="inv-body rt" lang="id">{!! $inv['body'] !!}</div>@endif

      <div class="inv-event">
        @if ($ev['subtitle'])<p class="eyebrow">{{ $ev['subtitle'] }}</p>@endif
        @if ($eventTitle !== '')<h3>{{ $ev['title'] }} @if ($ev['accent'])<em>{{ $ev['accent'] }}</em>@endif</h3>@endif
      </div>

      @if ($ev['date'] || $ev['time'] || $ev['venue'])
      <dl class="facts">
        @if ($ev['date'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.4"/></svg>{{ __('Tanggal') }}</dt>
            <dd><span>{{ $ev['date'] }}</span></dd>
          </div>
        @endif
        @if ($ev['time'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.4" fill="none"/></svg>{{ __('Jam') }}</dt>
            <dd><span>{{ $ev['time'] }}</span>@if ($ev['doors'])<small>{{ $ev['doors'] }}</small>@endif</dd>
          </div>
        @endif
        @if ($ev['venue'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0113 0c0 4.8-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="12" cy="10" r="2.2" fill="currentColor"/></svg>{{ __('Venue') }}</dt>
            <dd>
              @if ($ev['maps'])<a href="{{ $ev['maps'] }}" target="_blank" rel="noopener">{{ $ev['venue'] }}</a>@else<span>{{ $ev['venue'] }}</span>@endif
              @if ($ev['address'])<small>{{ $ev['address'] }}</small>@endif
            </dd>
          </div>
        @endif
      </dl>
      @endif

      @if ($rundown)
        <p class="inv-run-h">{{ __('Rundown') }}</p>
        <ul class="inv-run">
          @foreach ($rundown as $r)<li><b>{{ $r['time'] }}</b><span>{{ $r['text'] }}</span></li>@endforeach
        </ul>
      @endif

      @if ($rsvpOpen || $guest->rsvp !== null)
        <section class="rsvp" id="rsvp">
          @if (!$editing || !$rsvpOpen)
            <div class="rsvp-done">
              <span class="rsvp-ok" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              <h3>{{ __('Terima kasih!') }}</h3>
              <p class="rsvp-sub">{{ $guest->rsvp === 'yes' ? ($guest->rsvp_count === 1 ? __('Kehadiran untuk 1 orang sudah tercatat.') : __('Kehadiran untuk :n orang sudah tercatat.', ['n' => $guest->rsvp_count])) : __('Kabar tidak hadir sudah tercatat.') }}</p>
              @if ($rsvpOpen)<a class="rsvp-link" href="{{ route('invitations.show', ['slug' => $guest->slug, 'ubah' => 1]) }}#rsvp">{{ __('Ubah jawaban') }}</a>@endif
              @if ($tickets->isNotEmpty())
                <div class="inv-qr">
                  <h4>{{ __('Tiket masuk') }}</h4>
                  <p class="hint">{{ __('Tunjukkan QR di pintu masuk. Satu QR untuk satu orang.') }}</p>
                  <div class="qr-list">
                    @foreach ($tickets as $t)
                      @php $assigned = \App\Support\InviteTickets::isAssigned($t); $png = route('invitations.qr', [$guest->slug, $t->ticket_code]); @endphp
                      <div class="qr-card">
                        <div class="who">{{ __('Tamu :i dari :n', ['i' => $loop->iteration, 'n' => $loop->count]) }}</div>
                        {!! \App\Support\QrCode::svg($t->ticket_code, '#111111', '#ffffff', 2) !!}
                        @if ($assigned)<div class="seatl">{{ __('Kursi :seat', ['seat' => $t->seat]) }}</div>@else<div class="seatl wait">{{ __('Kursi menyusul') }}</div>@endif
                        <code>{{ $t->ticket_code }}</code>
                        <a class="qr-one" href="{{ $png }}" download data-qr-png>{{ __('Unduh QR') }}</a>
                      </div>
                    @endforeach
                  </div>
                  @if ($tickets->count() > 1)<button type="button" class="qr-dl" id="qrAll">{{ __('Unduh semua QR') }}</button>@endif
                </div>
              @endif
            </div>
          @else
            <form method="POST" action="{{ route('invitations.rsvp', $guest->slug) }}">
              @csrf
              <h3>{{ __('Konfirmasi kehadiran') }}</h3>
              <p class="rsvp-sub">{{ $rsvpMax > 1 ? __('Undangan berlaku untuk maksimal :n orang.', ['n' => $rsvpMax]) : __('Undangan berlaku untuk 1 orang.') }}</p>
              @if ($errors->has('rsvp') || $errors->has('count'))<p class="rsvp-err" role="alert">{{ $errors->first('rsvp') ?: $errors->first('count') }}</p>@endif
              @php $picked = old('rsvp', $guest->rsvp ?? 'yes'); $count = (int) old('count', $guest->rsvp === 'yes' ? $guest->rsvp_count : $rsvpMax); @endphp
              <div class="seg" role="radiogroup" aria-label="{{ __('Konfirmasi kehadiran') }}">
                <label><input type="radio" name="rsvp" value="yes" @checked($picked === 'yes')><span>{{ __('Hadir') }}</span></label>
                <label><input type="radio" name="rsvp" value="no" @checked($picked === 'no')><span>{{ __('Tidak hadir') }}</span></label>
              </div>
              @if ($rsvpMax > 1)
                <div class="rsvp-count">
                  <p class="rsvp-lbl">{{ __('Jumlah yang datang') }}</p>
                  <div class="seg" style="grid-template-columns: repeat({{ min($rsvpMax, 5) }}, minmax(0, 1fr))" role="radiogroup" aria-label="{{ __('Jumlah yang datang') }}">
                    @for ($i = 1; $i <= $rsvpMax; $i++)
                      <label><input type="radio" name="count" value="{{ $i }}" @checked(min(max($count, 1), $rsvpMax) === $i)><span>{{ $i === 1 ? __('1 orang') : __(':n orang', ['n' => $i]) }}</span></label>
                    @endfor
                  </div>
                </div>
              @else
                <input type="hidden" name="count" value="1">
              @endif
              <button class="btn rsvp-send" type="submit">{{ __('Kirim') }}</button>
            </form>
          @endif
        </section>
      @endif

      @if ($eventUrl)<div class="hero-cta"><a class="btn" href="{{ $eventUrl }}">{{ $inv['button'] }}</a></div>@endif
      @if ($inv['closing'] !== '')<p class="inv-close">{!! nl2br(e($inv['closing'])) !!}</p>@endif
    </div>
  </section>

  <footer class="footer inv-foot">
    @if ($ornOn)
      @include('partials.ornament', ['key' => $orn, 'place' => 'bottom', 'uid' => 'f'])
    @endif
    <p class="copy">{{ __('Undangan ini khusus untuk :name.', ['name' => $guest->name]) }}</p>
  </footer>
@if ($tickets->count() > 1)
<script>
  document.getElementById('qrAll').addEventListener('click', function () {
    var links = Array.prototype.slice.call(document.querySelectorAll('[data-qr-png]'));
    links.forEach(function (a, i) { setTimeout(function () { a.click(); }, i * 700); });
  });
</script>
@endif
</body>
</html>
