@extends('tickets.layout')
@section('title', __('Pesanan :code', ['code' => $order->code]))
@section('body')
  @include('tickets.partials.event-head')

  @if ($errors->any())<p class="tk-alert">{{ $errors->first() }}</p>@endif

  <section class="tk-card tk-order">
    <div class="tk-order-head">
      <div>
        <span class="tk-muted small">{{ __('Kode pesanan') }}</span>
        <strong class="tk-code">{{ $order->code }}</strong>
      </div>
      <span class="tk-status s-{{ $order->status }}">{{ $order->statusLabel() }}</span>
    </div>
    <dl class="tk-dl">
      <div><dt>{{ __('Nama') }}</dt><dd>{{ $order->name }}</dd></div>
      <div><dt>{{ __('Kursi') }}</dt><dd>{{ $order->seatList() }}</dd></div>
      @if ($order->total > 0)<div><dt>{{ __('Total') }}</dt><dd>{{ \App\Support\Ticketing::rupiah($order->total) }}</dd></div>@endif
    </dl>

    @if ($order->status === 'pending')
      <p class="tk-muted">{{ __('Sisa waktu bayar') }} <b id="deadline" data-at="{{ $order->expires_at?->toIso8601String() }}">{{ \App\Support\Ticketing::HOLD_MINUTES }}:00</b>. {{ __('Lewat dari itu, kursi dilepas.') }}</p>
      @if ($order->snap_token && $clientKey)
        <button class="tk-btn wide" type="button" id="payBtn">{{ __('Bayar sekarang') }}</button>
      @endif
      <p class="tk-muted small">{{ __('Halaman ini diperbarui otomatis setelah pembayaran diterima.') }}</p>
    @elseif ($order->status === 'expired')
      <p>{{ __('Waktu pembayaran habis dan kursi sudah dilepas.') }}</p>
      <a class="tk-btn wide" href="{{ route('tickets.show') }}">{{ __('Pesan lagi') }}</a>
    @elseif ($order->status === 'cancelled')
      <p>{{ __('Pesanan ini dibatalkan.') }}</p>
      <a class="tk-btn wide" href="{{ route('tickets.show') }}">{{ __('Pesan lagi') }}</a>
    @elseif ($order->status === 'refund')
      <p>{{ __('Pembayaran diterima, tetapi kursi sudah tidak tersedia. Panitia akan menghubungi kamu untuk pengembalian dana.') }}</p>
    @endif

    @if ($cancellable)
      <form method="POST" action="{{ route('tickets.cancel', $order->code) }}" class="tk-cancel" onsubmit="return confirm({{ Js::from(__('Batalkan pesanan ini? Kursi dilepas dan kamu bisa memilih ulang.')) }})">
        @csrf
        <input type="hidden" name="t" value="{{ $order->access_token }}">
        <button class="tk-btn ghost wide" type="submit">{{ __('Batalkan pesanan') }}</button>
      </form>
    @endif
  </section>

  @if ($order->isValid())
    <p class="tk-muted tk-center">{{ __('Tunjukkan QR saat masuk. Satu QR untuk satu kursi.') }}</p>
    <div class="tk-tickets">
      @foreach ($tickets as $t)
        @php $cat = collect($order->seats)->firstWhere('seat', $t->seat); @endphp
        <article class="tk-ticket">
          <div class="tk-qr">{!! \App\Support\QrCode::svg($t->ticket_code, '#111111', '#ffffff', 2) !!}</div>
          <div class="tk-ticket-info">
            <span class="tk-muted small">{{ __('Kursi') }}</span>
            <strong class="tk-seat">{{ $t->seat }}</strong>
            <span>{{ $cat['label'] ?? $t->category }}</span>
            <code>{{ $t->ticket_code }}</code>
            @if ($t->checked_in_at)<span class="tk-status s-confirmed">{{ __('Sudah masuk') }}</span>@endif
          </div>
        </article>
      @endforeach
    </div>
  @endif

  <p class="tk-center"><a class="tk-link" href="{{ route('home') }}">{{ __('Kembali ke halaman acara') }}</a></p>
@endsection

@if ($order->status === 'pending')
@push('scripts')
  @if ($order->snap_token && $clientKey)
    <script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
  @endif
  <script>
    (function () {
      var btn = document.getElementById('payBtn');
      if (btn) btn.addEventListener('click', function () {
        if (!window.snap) return;
        window.snap.pay(@json($order->snap_token), {
          onSuccess: function () { location.reload(); },
          onPending: function () { location.reload(); },
          onError: function () { location.reload(); }
        });
      });
      var d = document.getElementById('deadline');
      if (d && d.dataset.at) {
        var end = new Date(d.dataset.at).getTime();
        var tick = function () {
          var left = Math.max(0, Math.round((end - Date.now()) / 1000));
          d.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
          if (left === 0) { location.reload(); return; }
          setTimeout(tick, 1000);
        };
        tick();
      }
      setTimeout(function () { if (!document.querySelector('iframe[id^="snap"]')) location.reload(); }, 20000);
    })();
  </script>
@endpush
@endif
