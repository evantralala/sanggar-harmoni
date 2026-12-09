@extends('admin.layout')
@section('title', __('Akun'))

@section('body')
@include('admin.partials.topnav')
<main class="page narrow">
  @include('admin.partials.alerts')

  <h1 class="page-title"><em>{{ __('Akun') }}</em></h1>

  <form class="card" method="POST" action="{{ route('admin.account.update') }}">
    @csrf
    <label class="field"><span>{{ __('Username') }}</span><input name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="50" autocomplete="username" autocapitalize="none"></label>
    <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email', str_ends_with((string) $user->email, '@admin.local') ? '' : $user->email) }}" required maxlength="190" autocomplete="email" autocapitalize="none" spellcheck="false"></label>
    <div class="grid">
      <label class="field"><span>{{ __('Password baru') }}</span><input type="password" name="password" minlength="8" autocomplete="new-password"></label>
      <label class="field"><span>{{ __('Ulangi password baru') }}</span><input type="password" name="password_confirmation" autocomplete="new-password"></label>
    </div>
    <label class="field"><span>{{ __('Password sekarang') }}</span><input type="password" name="current_password" required autocomplete="current-password"></label>
    <button class="btn primary" type="submit">{{ __('Simpan') }}</button>
  </form>

</main>
@endsection
