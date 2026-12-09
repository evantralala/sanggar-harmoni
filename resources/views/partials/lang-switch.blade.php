<nav class="lang-switch" aria-label="{{ __('Bahasa') }}">
  <a href="{{ route('language', 'id') }}" @class(['on' => app()->getLocale() === 'id']) hreflang="id" lang="id">ID</a>
  <a href="{{ route('language', 'en') }}" @class(['on' => app()->getLocale() === 'en']) hreflang="en" lang="en">EN</a>
</nav>
