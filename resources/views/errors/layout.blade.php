@php
  $t = \App\Models\Concert::adminTheme();
  $light = \App\Support\ConcertDefaults::isLight($t['bg']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="{{ $t['bg'] }}">
  <title>{{ $title }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($t)) }}">
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::fontsUrl($t) }}">
  <style>
    * { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; }
    body {
      display: grid; place-items: center; padding: 24px; text-align: center;
      background: radial-gradient(ellipse at 50% 0%, color-mix(in srgb, {{ $t['accent'] }} 14%, transparent), transparent 60%), {{ $t['bg'] }};
      color: {{ $t['ink'] }}; font-family: "{{ $t['headingFont'] }}", system-ui, sans-serif;
    }
    main { max-width: 440px; }
    svg { width: 30px; color: {{ $t['accent'] }}; }
    .code { margin: 14px 0 0; font: italic 400 18px "{{ $t['bodyFont'] }}", Georgia, serif; color: color-mix(in srgb, {{ $t['ink'] }} 55%, transparent); }
    h1 { margin: 4px 0 10px; font: 400 clamp(34px, 8vw, 52px)/1.1 "{{ $t['accentFont'] }}", Georgia, serif; font-style: italic; color: {{ $t['accent'] }}; }
    p { margin: 0 0 28px; font: 400 19px/1.5 "{{ $t['bodyFont'] }}", Georgia, serif; color: color-mix(in srgb, {{ $t['ink'] }} 78%, transparent); }
    a {
      display: inline-flex; align-items: center; min-height: 46px; padding: 0 24px; border-radius: 999px; text-decoration: none;
      font-weight: 500; font-size: 15px; background: {{ $t['accent'] }}; color: {{ \App\Support\ConcertDefaults::isLight($t['accent']) ? '#14110a' : '#ffffff' }};
    }
  </style>
</head>
<body>
  <main>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/></svg>
    <p class="code">{{ $code }}</p>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ $href ?? url('/') }}">{{ $button ?? __('Ke beranda') }}</a>
  </main>
</body>
</html>
