@php  $t = $theme; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $t['bg'] }}">
  <title>{{ __('Segera hadir') }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($t)) }}">
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::fontsUrl($t) }}">
  <style>
    html, body { height: 100%; margin: 0; }
    body { display: grid; place-items: center; background: {{ $t['bg'] }}; color: {{ $t['ink'] }}; font-family: "{{ $t['headingFont'] }}", system-ui, sans-serif; text-align: center; padding: 24px; }
    em { font-family: "{{ $t['accentFont'] }}", Georgia, serif; color: {{ $t['accent'] }}; font-size: clamp(40px, 10vw, 80px); display: block; line-height: 1.1; }
    svg { width: 30px; color: {{ $t['accent'] }}; }
  </style>
</head>
<body>
  <div>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/></svg>
    <em>{{ __('Segera hadir') }}</em>
  </div>
</body>
</html>
