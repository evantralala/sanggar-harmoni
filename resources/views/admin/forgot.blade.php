@extends('admin.layout')
@section('title', 'Lupa password')
@section('body')
<main class="login">
  <form class="login-card" method="POST" action="{{ route('forgot.send') }}">
    @csrf
    <h1>Lupa <em>password</em></h1>
    <p class="muted small">Kode reset akan dikirim ke email akun.</p>

    @if ($errors->any())<p class="alert error">{{ $errors->first() }}</p>@endif

    <label class="field"><span>Username atau email</span>
      <input name="login" value="{{ old('login') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
    </label>
    <button class="btn primary wide" type="submit">Kirim kode</button>
    <p class="login-help"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
  </form>
</main>
@endsection
