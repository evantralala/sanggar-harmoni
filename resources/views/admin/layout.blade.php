@php
  $t = $theme ?? \App\Support\ConcertDefaults::blank()['theme'];
  $isLight = \App\Support\ConcertDefaults::isLight($t['bg']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" style="color-scheme: {{ $isLight ? 'light' : 'dark' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="{{ $t['bg'] }}">
  <title>@yield('title', __('Admin')) | {{ config('app.name') }}</title>
  @php
    $fav = $favicon ?? null;
    if ($fav === null) {
      try { $live = \App\Models\Concert::live(); $fav = $live ? $live->publishedContent()['meta']['favicon'] : ''; }
      catch (\Throwable $e) { $fav = ''; }
    } @endphp
  @if ($fav)
    <link rel="icon" href="{{ $fav }}">
  @else
    <link rel="icon" type="image/svg+xml" href="{{ route('icon', \App\Support\ConcertDefaults::iconParams($t)) }}">
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::fontsUrl($t) }}">
  <style>
    :root {
      --bg: {{ $t['bg'] }};
      --ink: {{ $t['ink'] }};
      --accent: {{ $t['accent'] }};
      --on-accent: {{ \App\Support\ConcertDefaults::onColor($t['accent']) }};
      --heading: "{{ $t['headingFont'] }}", "Inter", sans-serif;
      --flourish: "{{ $t['accentFont'] }}", Georgia, serif;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
  <script>
    window.I18N = @json(\App\Support\Lang::js('admin'));
    window.t = function (key, rep) {
      return String(window.I18N[key] || key).replace(/:(\w+)/g, function (m, k) { return rep && k in rep ? rep[k] : m; });
    };
  </script>
  @stack('head')
</head>
<body>
  <div class="backdrop" aria-hidden="true"><i></i><i></i><i></i></div>
  @yield('body')
  @stack('scripts')
</body>
</html>
