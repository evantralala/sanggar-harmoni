<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ __('Iklan pop-up') }}</title>
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::fontsUrl($theme) }}">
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
      @unless (\App\Support\ConcertDefaults::isLight($theme['accent']))--on-gold: #ffffff;@endunless
    }
    html, body { margin: 0; height: 100%; overflow: hidden; background: radial-gradient(80% 60% at 50% 30%, #1d1d22, #0b0b0d) !important; pointer-events: none; }
    body::before, body::after { display: none !important; }
    .ad-pop, .ad-pop[hidden] { position: absolute; display: grid; background: none; backdrop-filter: none; -webkit-backdrop-filter: none; padding: 0; }
    .ad-box { animation: none; width: 340px; max-height: none; }
    .ad-x { display: none; }
  </style>
</head>
<body>
  @include('partials.popup', ['popup' => $popup])
</body>
</html>
