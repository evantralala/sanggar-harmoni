@extends('admin.layout')
@section('title', 'Masuk')
@section('body')
<main class="login">
  <form class="login-card" method="POST" action="{{ url('/admin/login') }}">
    @csrf
    <svg class="login-star" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/></svg>
    <h1><em>Admin</em></h1>

    @if ($errors->any())<p class="alert error">{{ $errors->first() }}</p>@endif

    <label class="field"><span>Username</span>
      <input name="username" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
    </label>
    <label class="field"><span>Password</span>
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
    <button class="btn primary wide" type="submit">Masuk</button>
    <p class="login-help"><a href="{{ route('forgot') }}">Lupa password?</a></p>
  </form>
</main>
@endsection
