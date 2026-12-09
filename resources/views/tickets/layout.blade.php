@php
  $t = $theme;
  $light = \App\Support\ConcertDefaults::isLight($t['bg']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" style="color-scheme: {{ $light ? 'light' : 'dark' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $t['bg'] }}">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title')</title>
  @if (!empty($meta['favicon']))
    <link rel="icon" href="{{ $meta['favicon'] }}">
  @else
    <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($t)) }}">
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::fontsUrl($t) }}">
  <style>
    :root {
      --bg: {{ $t['bg'] }};
      --ink: {{ $t['ink'] }};
      --gold: {{ $t['accent'] }};
      --on-gold: {{ \App\Support\ConcertDefaults::onColor($t['accent']) }};
      --font: "{{ $t['headingFont'] }}", system-ui, sans-serif;
      --text: "{{ $t['bodyFont'] }}", Georgia, serif;
      --serif: "{{ $t['accentFont'] }}", Georgia, serif;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('assets/css/tiket.css') }}?v={{ filemtime(public_path('assets/css/tiket.css')) }}">
  @stack('head')
</head>
<body>
  <header class="tk-top">
    <a class="tk-brand" href="{{ route('home') }}">
      @if (!empty($meta['logo']))
        <img src="{{ $meta['logo'] }}" alt="{{ $meta['brandName'] ?: __('Beranda') }}">
      @else
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/></svg>
        <span>{{ ($meta['brandName'] ?? '') ?: config('app.name') }}</span>
      @endif
    </a>
    @include('partials.lang-switch')
  </header>
  <main class="tk-wrap">
    @yield('body')
  </main>
  @stack('scripts')
</body>
</html>
