@extends('tickets.layout')
@section('title', __('Pesanan :code', ['code' => $order->code]))
@php
  $paying = $order->status === 'pending' && $order->mode === 'paid';
  $labels = \App\Support\Ticketing::PAY_LABELS;
  $holdTotal = \App\Support\Ticketing::HOLD_MINUTES * 60;
  $left = $order->expires_at ? max(0, (int) now()->diffInSeconds($order->expires_at, false)) : 0;
  $current = in_array($order->pay_method, $methods, true) ? $order->pay_method : $methods[0];
  $amount = \App\Support\Ticketing::rupiah($order->total);
  $fest = $order->isFestival();
@endphp
@section('body')
  <div data-order-status="{{ $order->status }}">
  @if ($errors->any())<p class="tk-alert">{{ $errors->first() }}</p>@endif

  @if ($order->mode === 'paid' && in_array($order->status, ['pending', 'paid'], true))
    @include('tickets.partials.steps', ['step' => $paying ? 2 : 4])
  @endif

  @if ($paying)
    <section class="tk-hold">
      <div class="tk-hold-row">
        <span>@include('tickets.partials.icon', ['name' => 'clock']){{ $fest ? __('Tiket ditahan selama') : __('Kursi ditahan selama') }}</span>
        <b id="deadline" data-at="{{ $order->expires_at?->toIso8601String() }}" data-total="{{ $holdTotal }}">{{ sprintf('%d:%02d', intdiv($left, 60), $left % 60) }}</b>
      </div>
      <div class="tk-track"><i id="holdBar" style="width: {{ round($left / $holdTotal * 100, 1) }}%"></i></div>
    </section>

    <details class="tk-sum">
      <summary>
        <span class="tk-ico-box">@include('tickets.partials.icon', ['name' => 'seat'])</span>
        <span class="tk-sum-main">
          <strong>{{ $fest ? __(':n tiket: :seats', ['n' => count($order->seats), 'seats' => $order->seatList()]) : __(':n kursi: :seats', ['n' => count($order->seats ?? []), 'seats' => $order->seatList()]) }}</strong>
          <span>{{ $eventTitle }}@if ($meta['date']), {{ $meta['date'] }}@endif</span>
        </span>
        <b>{{ $amount }}</b>
        @include('tickets.partials.icon', ['name' => 'down'])
      </summary>
      <dl class="tk-dl">
        <div><dt>{{ __('Kode pesanan') }}</dt><dd>{{ $order->code }}</dd></div>
        <div><dt>{{ __('Nama') }}</dt><dd>{{ $order->name }}</dd></div>
        @foreach ($order->seats ?? [] as $s)
          <div><dt>@if ($fest){{ $s['label'] }}@else{{ __('Kursi :seat', ['seat' => $s['seat']]) }}, {{ $s['label'] }}@endif</dt><dd>{{ \App\Support\Ticketing::rupiah((int) $s['price']) }}</dd></div>
        @endforeach
        <div><dt>{{ __('Total') }}</dt><dd>{{ $amount }}</dd></div>
      </dl>
    </details>

    <h2 class="tk-h">{!! __('Pilih cara <em>bayar</em>') !!}</h2>
    <div class="tk-methods" role="radiogroup" aria-label="{{ __('Cara bayar') }}">
      @foreach ($methods as $key)
        <label class="tk-method">
          <input type="radio" name="method" value="{{ $key }}" data-short="{{ __($labels[$key][1]) }}" @checked($key === $current)>
          <span class="tk-ico-box">@include('tickets.partials.icon', ['name' => $key])</span>
          <span class="tk-method-text">
            <strong>{{ __($labels[$key][0]) }}@if ($key === 'qris') <em>{{ __('Paling cepat') }}</em>@endif</strong>
            <span>{{ __($labels[$key][2]) }}</span>
          </span>
          <i class="tk-radio" aria-hidden="true"></i>
        </label>
      @endforeach
    </div>

    @if ($cancellable)
      <form method="POST" action="{{ route('tickets.cancel', $order->code) }}" class="tk-cancel-link" onsubmit="return confirm({{ Js::from($fest ? __('Batalkan pesanan ini? Tiket dilepas dan kamu bisa memesan ulang.') : __('Batalkan pesanan ini? Kursi dilepas dan kamu bisa memilih ulang.')) }})">
        @csrf
        <input type="hidden" name="t" value="{{ $order->access_token }}">
        <button type="submit">{{ __('Batalkan pesanan') }}</button>
      </form>
    @endif

    <div class="tk-bar tk-paybar">
      <p class="tk-alert" id="payError" role="alert" hidden></p>
      <button class="tk-btn" type="button" id="payBtn">{{ __('Bayar :amount dengan :method', ['amount' => $amount, 'method' => __($labels[$current][1])]) }}</button>
      <p class="tk-secure">@include('tickets.partials.icon', ['name' => 'lock']){{ __('Pembayaran diproses aman oleh Midtrans') }}</p>
    </div>
  @else
    @include('tickets.partials.event-head')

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
        <div><dt>{{ $fest ? __('Tiket') : __('Kursi') }}</dt><dd>{{ $order->seatList() }}</dd></div>
        @if ($order->total > 0)<div><dt>{{ __('Total') }}</dt><dd>{{ $amount }}</dd></div>@endif
      </dl>

      @if ($order->status === 'expired')
        <p>{{ $fest ? __('Waktu pembayaran habis dan tiket sudah dilepas.') : __('Waktu pembayaran habis dan kursi sudah dilepas.') }}</p>
        <a class="tk-btn wide" href="{{ route('tickets.show') }}">{{ __('Pesan lagi') }}</a>
      @elseif ($order->status === 'cancelled')
        <p>{{ __('Pesanan ini dibatalkan.') }}</p>
        <a class="tk-btn wide" href="{{ route('tickets.show') }}">{{ __('Pesan lagi') }}</a>
      @elseif ($order->status === 'refund')
        <p>{{ $fest ? __('Pembayaran diterima, tetapi kuota tiket sudah habis. Panitia akan menghubungi kamu untuk pengembalian dana.') : __('Pembayaran diterima, tetapi kursi sudah tidak tersedia. Panitia akan menghubungi kamu untuk pengembalian dana.') }}</p>
      @endif

      @if ($cancellable)
        <form method="POST" action="{{ route('tickets.cancel', $order->code) }}" class="tk-cancel" onsubmit="return confirm({{ Js::from($fest ? __('Batalkan pesanan ini? Tiket dilepas dan kamu bisa memesan ulang.') : __('Batalkan pesanan ini? Kursi dilepas dan kamu bisa memilih ulang.')) }})">
          @csrf
          <input type="hidden" name="t" value="{{ $order->access_token }}">
          <button class="tk-btn ghost wide" type="submit">{{ __('Batalkan pesanan') }}</button>
        </form>
      @endif
    </section>

    @if ($order->isValid())
      <p class="tk-muted tk-center">{{ $fest ? __('Tunjukkan QR saat masuk. Satu QR untuk satu orang.') : __('Tunjukkan QR saat masuk. Satu QR untuk satu kursi.') }}</p>
      <div class="tk-tickets">
        @foreach ($tickets as $t)
          @php $cat = collect($order->seats)->firstWhere('seat', $t->seat); @endphp
          <article class="tk-ticket">
            <div class="tk-qr">{!! \App\Support\QrCode::svg($t->ticket_code, '#111111', '#ffffff', 2) !!}</div>
            <div class="tk-ticket-info">
              @if ($fest)
              <span class="tk-muted small">{{ __('Tiket :i dari :n', ['i' => $loop->iteration, 'n' => $loop->count]) }}</span>
              <strong class="tk-seat">{{ $cat['label'] ?? $t->category }}</strong>
              <span>{{ __('Festival, berdiri') }}</span>
              @else
              <span class="tk-muted small">{{ __('Kursi') }}</span>
              <strong class="tk-seat">{{ $t->seat }}</strong>
              <span>{{ $cat['label'] ?? $t->category }}</span>
              @endif
              <code>{{ $t->ticket_code }}</code>
              @if ($t->checked_in_at)<span class="tk-status s-confirmed">{{ __('Sudah masuk') }}</span>@endif
            </div>
          </article>
        @endforeach
      </div>
    @endif

    <p class="tk-center"><a class="tk-link" href="{{ route('home') }}">{{ __('Kembali ke halaman acara') }}</a></p>
  @endif
  </div>
@endsection

@if ($paying)
@push('scripts')
  @if ($clientKey)
    <script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
  @endif
  <script>
    window.I18N = @json(\App\Support\Lang::js('ticket'));
    window.PAY = {
      url: @json(route('tickets.pay', $order->code)),
      t: @json($order->access_token),
      csrf: @json(csrf_token()),
      amount: @json($amount)
    };
  </script>
  <script src="{{ asset('assets/js/bayar.js') }}?v={{ filemtime(public_path('assets/js/bayar.js')) }}"></script>
@endpush
@endif
