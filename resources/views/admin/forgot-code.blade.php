@extends('admin.layout')
@section('title', __('Masukkan kode'))
@section('body')
<main class="login">
  <div class="login-lang">@include('partials.lang-switch')</div>
  <div class="login-card">
    <h1>{!! __('Masukkan <em>kode</em>') !!}</h1>
    <p class="muted small">{{ __('Cek email :email. Kalau tidak ada di kotak masuk, coba lihat folder spam.', ['email' => $masked]) }}</p>

    @if (session('status'))<p class="alert ok">{{ session('status') }}</p>@endif
    @if ($errors->any())<p class="alert error">{{ $errors->first() }}</p>@endif

    <form method="POST" action="{{ route('forgot.reset') }}" class="stack">
      @csrf
      <label class="field"><span>{{ __('Kode 6 angka') }}</span>
        <input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*" class="code-input" autofocus>
      </label>
      <label class="field"><span>{{ __('Password baru') }}</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label class="field"><span>{{ __('Ulangi password baru') }}</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
      <button class="btn primary wide" type="submit">{{ __('Ganti password') }}</button>
    </form>

    <form method="POST" action="{{ route('forgot.resend') }}" class="resend">
      @csrf
      <button class="btn ghost wide" type="submit" id="resendBtn" data-wait="{{ $wait }}" @disabled($wait > 0)>{{ __('Kirim ulang kode') }}</button>
    </form>
    <p class="login-help"><a href="{{ route('forgot') }}">{{ __('Ganti username atau email') }}</a></p>
  </div>
</main>
<script>
  (function () {
    var b = document.getElementById('resendBtn');
    var left = parseInt(b.dataset.wait, 10) || 0;
    var label = 'Kirim ulang kode';
    function tick() {
      if (left > 0) { b.disabled = true; b.textContent = label + ' (' + left + ')'; left--; setTimeout(tick, 1000); }
      else { b.disabled = false; b.textContent = label; }
    }
    tick();
  })();
</script>
@endsection
