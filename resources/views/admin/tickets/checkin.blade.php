@extends('admin.layout')
@section('title', __('Check-in') . ' ' . $concert->label())

@section('body')
@include('admin.partials.topnav')
<main class="page checkin-page">
  <div class="page-head">
    <div>
      <a class="back" href="{{ route('admin.tickets', $concert) }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ __('Tiket') }}</span>
      </a>
      <h1 class="page-title"><em>{{ __('Check-in') }}</em></h1>
    </div>
  </div>

  <section class="card checkin-card">
    <div class="scanner" id="scanner">
      <video id="cam" playsinline muted></video>
      <div class="scan-frame" aria-hidden="true"></div>
      <button class="btn primary" type="button" id="camBtn">{{ __('Buka kamera') }}</button>
    </div>
    <p class="muted small" id="camNote" hidden>{{ __('Kamera tidak bisa membaca QR di browser ini. Ketik kode tiket di bawah.') }}</p>

    <form id="manual" class="inline-form">
      <input id="code" name="code" placeholder="{{ __('Kode tiket') }}" autocomplete="off" autocapitalize="characters" spellcheck="false">
      <button class="btn" type="submit">{{ __('Cek') }}</button>
    </form>

    <div class="result" id="result" hidden>
      <strong id="rTitle"></strong>
      <span class="r-seat" id="rSeat"></span>
      <span id="rName"></span>
      <small id="rDetail"></small>
    </div>
  </section>
</main>

<script>
  (function () {
    var url = @json(route('admin.checkin.scan', $concert));
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var video = document.getElementById('cam');
    var btn = document.getElementById('camBtn');
    var result = document.getElementById('result');
    var busy = false;
    var last = '';
    var lastAt = 0;

    function show(data) {
      result.hidden = false;
      result.className = 'result ' + (data.ok ? 'ok' : 'bad');
      document.getElementById('rTitle').textContent = data.title || '';
      document.getElementById('rSeat').textContent = data.seat ? data.seat + (data.category ? ' ' + data.category : '') : (data.category || '');
      document.getElementById('rName').textContent = data.name || '';
      document.getElementById('rDetail').textContent = data.detail || '';
      if (navigator.vibrate) navigator.vibrate(data.ok ? 80 : [60, 60, 60]);
    }

    function check(code) {
      code = String(code || '').trim();
      if (!code || busy) return;
      var now = Date.now();
      if (code === last && now - lastAt < 4000) return;
      last = code; lastAt = now; busy = true;
      fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ code: code })
      }).then(function (r) { return r.json(); }).then(show)
        .catch(function () { show({ ok: false, title: t('Gagal terhubung'), detail: t('Coba lagi') }); })
        .finally(function () { busy = false; });
    }

    document.getElementById('manual').addEventListener('submit', function (e) {
      e.preventDefault();
      var input = document.getElementById('code');
      last = '';
      check(input.value);
      input.value = '';
    });

    btn.addEventListener('click', function () {
      if (!('BarcodeDetector' in window) || !navigator.mediaDevices) {
        document.getElementById('camNote').hidden = false;
        btn.hidden = true;
        return;
      }
      var detector = new window.BarcodeDetector({ formats: ['qr_code'] });
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (stream) {
        video.srcObject = stream;
        video.play();
        btn.hidden = true;
        document.getElementById('scanner').classList.add('on');
        var loop = function () {
          if (video.readyState >= 2) {
            detector.detect(video).then(function (codes) {
              if (codes.length) check(codes[0].rawValue);
            }).catch(function () {});
          }
          setTimeout(loop, 350);
        };
        loop();
      }).catch(function () {
        document.getElementById('camNote').hidden = false;
        document.getElementById('camNote').textContent = t('Izin kamera ditolak. Ketik kode tiket di bawah.');
      });
    });
  })();
</script>
@endsection
