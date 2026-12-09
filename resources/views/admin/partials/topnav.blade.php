<header class="top">
  <a class="app-name" href="{{ route('admin.events') }}">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/></svg>
    <span>{{ __('Admin') }}</span>
  </a>
  <nav class="top-actions">
    <a class="btn small ghost {{ request()->routeIs('admin.events') ? 'on' : '' }}" href="{{ route('admin.events') }}">{{ __('Event') }}</a>
    <a class="btn small ghost {{ request()->routeIs('admin.venues*') ? 'on' : '' }}" href="{{ route('admin.venues') }}">{{ __('Denah') }}</a>
    <a class="btn small ghost {{ request()->routeIs('admin.account') ? 'on' : '' }}" href="{{ route('admin.account') }}">{{ __('Akun') }}</a>
    <a class="btn small ghost hide-sm" href="{{ route('home') }}" target="_blank" rel="noopener">{{ __('Lihat website') }}</a>
    @include('partials.lang-switch')
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn small ghost" type="submit">{{ __('Keluar') }}</button></form>
  </nav>
</header>
