@php
    $m = $data['meta'];
    $h = $data['hero'];
    $fullTitle = trim($m['title'] . ' ' . $m['titleAccent']) ?: __('Konser');
    $brand = $m['brandName'] ?: config('app.name');
    $poster = $h['poster'] ?: null;
    $songsVisible = collect($sections)->contains('key', 'songs');
    $preview = $preview ?? false;
    $orn = $theme['ornament'];
    $ornOn = $orn !== 'none' && $theme['ornamentStrength'] > 0;
    $patterns = ['natal', 'lebaran', 'jepang', 'paskah', 'imlek'];
    $bodyClass = trim((\App\Support\ConcertDefaults::isLight($theme['bg']) ? 'light ' : '') . ($theme['grain'] ? 'grain ' : '') . ($ornOn ? '' : 'no-orn ') . ($ornOn && in_array($orn, $patterns, true) ? 'pat-' . $orn : ''));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $theme['bg'] }}">
  @if ($preview)<meta name="robots" content="noindex, nofollow">@endif
  <title>{{ $fullTitle }} | {{ $brand }}</title>
  <meta name="description" content="{{ __('Buku program :title oleh :brand: susunan acara, lirik dan terjemahan, serta para pengisi acara.', ['title' => $fullTitle, 'brand' => $brand]) }}">

  <meta property="og:title" content="{{ $fullTitle }} | {{ $brand }}">
  <meta property="og:description" content="{{ trim($m['date'] . ' ' . $m['venue']) }}">
  @if ($poster)<meta property="og:image" content="{{ url($poster) }}">@endif
  <meta property="og:type" content="website">

  @if ($m['favicon'])
    <link rel="icon" href="{{ $m['favicon'] }}">
    <link rel="apple-touch-icon" href="{{ $m['favicon'] }}">
  @else
    <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($theme)) }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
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

  <a class="skip" href="#main">{{ __('Lompat ke isi') }}</a>

  <header class="topbar" id="topbar">
    <a class="brand" href="#top">
      @if ($m['logo'])
        <img src="{{ $m['logo'] }}" alt="{{ $brand }}">
      @else
        <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/><circle cx="12" cy="22.3" r="1.1" fill="currentColor"/></svg>
        <span>{{ $brand }}</span>
      @endif
    </a>
    @include('partials.lang-switch')
    <span class="progress" id="progress" aria-hidden="true"></span>
  </header>

  <nav class="rail" id="rail" aria-label="{{ __('Lompat ke bagian') }}"></nav>

  <section class="hero" id="top">
    <div class="hero-media" aria-hidden="true" @if ($poster) style="background-image:url('{{ $poster }}')" @endif>
      @if ($h['videoType'] === 'mp4' && $h['video'])
        <video class="hero-video" id="heroVideo" muted loop playsinline preload="metadata"
               @if ($poster) poster="{{ $poster }}" @endif data-src="{{ $h['video'] }}"></video>
      @elseif ($youtubeId)
        <div class="hero-yt" id="heroYt" data-id="{{ $youtubeId }}"></div>
      @endif
    </div>
    <div class="hero-glow" aria-hidden="true"></div>
    <div class="sparkles" id="sparkles" aria-hidden="true"></div>
    <div class="hero-shade" aria-hidden="true"></div>
    @if ($ornOn)
      @include('partials.ornament', ['key' => $orn, 'place' => 'top', 'uid' => 'h', 'img' => $theme['ornamentImage']])
      @include('partials.ornament', ['key' => $orn, 'place' => 'bottom', 'uid' => 'h'])
    @endif

    <div class="hero-inner wrap">
      @if ($m['presenter'])<p class="eyebrow">{{ $m['presenter'] }}</p>@endif
      <h1 class="hero-title">{{ $m['title'] }} @if ($m['titleAccent'])<em>{{ $m['titleAccent'] }}</em>@endif</h1>
      @if ($m['subtitle'])<p class="hero-sub">{{ $m['subtitle'] }}</p>@endif

      @if ($h['showFacts'])
      <dl class="facts">
        @if ($m['date'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.4"/></svg>{{ __('Tanggal') }}</dt>
            <dd><span>{{ $m['date'] }}</span>@if ($h['showCountdown'])<small id="countdown" hidden></small>@endif</dd>
          </div>
        @endif
        @if ($m['time'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.4" fill="none"/></svg>{{ __('Jam') }}</dt>
            <dd><span>{{ $m['time'] }}</span>@if ($m['doorsOpen'])<small>{{ $m['doorsOpen'] }}</small>@endif</dd>
          </div>
        @endif
        @if ($m['venue'])
          <div>
            <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0113 0c0 4.8-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="12" cy="10" r="2.2" fill="currentColor"/></svg>{{ __('Venue') }}</dt>
            <dd>
              @if ($m['mapsUrl'])<a href="{{ $m['mapsUrl'] }}" target="_blank" rel="noopener">{{ $m['venue'] }}</a>@else<span>{{ $m['venue'] }}</span>@endif
              @if ($m['venueAddress'])<small>{{ $m['venueAddress'] }}</small>@endif
            </dd>
          </div>
        @endif
      </dl>
      @endif

      @if ($h['showButtons'])
      <div class="hero-cta">
        @php
          $navOf = function ($key, $fallback) use ($sections) {
              foreach ($sections as $sec) {
                  if ($sec['key'] === $key) return $sec['navLabel'] !== '' ? $sec['navLabel'] : $fallback;
              }
              return $fallback;
          };
        @endphp
        @if (!empty($ticket))<a class="btn" href="{{ $ticket['url'] }}">{{ $ticket['label'] }}</a>@endif
        @if (collect($sections)->contains('key', 'program'))<a class="btn {{ !empty($ticket) ? 'ghost' : '' }}" href="#program">{{ app()->getLocale() === 'id' ? 'Lihat ' . mb_strtolower($navOf('program', 'program')) : __('Lihat program') }}</a>@endif
        @if ($songsVisible)<a class="btn ghost" href="#songs">{{ $navOf('songs', __('Lirik & makna')) }}</a>@endif
      </div>
      @endif
    </div>
  </section>

  <main id="main">
    @foreach ($sections as $s)
      @include('partials.sections.' . $s['key'], ['s' => $s, 'soft' => $loop->even])
    @endforeach
  </main>

  @php  $f = $data['footer']; @endphp
  <footer class="footer" id="footer">
    <div class="sparkles" id="sparkles2" aria-hidden="true"></div>
    @if ($ornOn)
      @include('partials.ornament', ['key' => $orn, 'place' => 'bottom', 'uid' => 'f'])
    @endif
    <div class="wrap">
      @include('partials.ornament', ['key' => $ornOn ? $orn : 'none', 'place' => 'glyph', 'img' => $theme['ornamentImage']])
      @if ($f['showGreeting'] && $f['greeting'])<p class="greeting">{{ $f['greeting'] }}</p>@endif
      @if ($f['showSocials'])<ul class="socials" id="socialList"></ul>@endif
      <div class="footer-grid">
        @if ($f['showContacts'] && count($f['contacts']))
          <div>
            <p class="eyebrow">{{ __('Hubungi kami') }}</p>
            <ul class="plain" id="contactList"></ul>
          </div>
        @endif
        @if ($f['showSponsors'] && collect($f['sponsors'])->where('visible', true)->count())
          <div>
            <p class="eyebrow">{{ __('Didukung oleh') }}</p>
            <ul class="sponsors" id="sponsorList"></ul>
          </div>
        @endif
      </div>
      @if ($f['copyright'])<p class="copy">{{ $f['copyright'] }}</p>@endif
    </div>
  </footer>

  @if ($preview)
    <div class="preview-chip">{{ $previewLabel ?? __('Pratinjau, belum tayang') }} @if ($backUrl)<a href="{{ $backUrl }}">{{ __('Kembali ke admin') }}</a>@endif</div>
  @endif

  @if (!empty($popup))@include('partials.popup')@endif

  <a class="to-top" id="toTop" href="#top" aria-label="{{ __('Kembali ke atas') }}">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 14l6-6 6 6" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round"/></svg>
  </a>

  <script>window.I18N = @json(\App\Support\Lang::js('public'));</script>
  <script id="concert-data" type="application/json">@json($data)</script>
  <script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}"></script>
</body>
</html>
