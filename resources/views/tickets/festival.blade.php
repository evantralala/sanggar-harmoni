@extends('tickets.layout')
@section('title', \App\Support\Ticketing::buttonLabel($config))
@php
  $paid = $config['mode'] === 'paid';
  $oldQty = (array) old('qty', []);
  $catData = [];
  foreach ($cats as $c) {
      $catData[$c['key']] = ['label' => $c['label'], 'price' => $c['price'], 'left' => $c['left'], 'open' => $c['status'] === 'open'];
  }
@endphp
@section('body')
  @if ($paid)@include('tickets.partials.steps', ['step' => 1])@endif
  @include('tickets.partials.event-head')

  <form method="POST" action="{{ route('tickets.store') }}" id="festivalForm" novalidate>
    @csrf
    @if ($errors->any())<p class="tk-alert" role="alert">{{ $errors->first() }}</p>@endif
    @if (session('status'))<p class="tk-alert ok" role="status">{{ session('status') }}</p>@endif

    <section class="tk-card">
      <h2>{{ __('Pilih tiket') }}</h2>
      <p class="tk-muted">{{ __('Festival, area berdiri tanpa nomor kursi. Maksimal :n tiket per pesanan.', ['n' => $config['maxPerOrder']]) }}</p>
      <div class="fx-list">
        @foreach ($cats as $c)
          @php $open = $c['status'] === 'open'; $val = $open ? max(0, min((int) ($oldQty[$c['key']] ?? 0), $c['left'], $config['maxPerOrder'])) : 0; @endphp
          <div class="fx-cat {{ $open ? '' : 'off' }}" data-cat="{{ $c['key'] }}">
            <div class="fx-head">
              <div class="fx-name">{{ $c['label'] }}</div>
              @if ($paid)<span class="fx-price">{{ \App\Support\Ticketing::rupiah($c['price']) }}</span>@endif
            </div>
            @if ($open)
              <div class="fx-step">
                <button type="button" class="fx-minus" aria-label="{{ __('Kurangi :name', ['name' => $c['label']]) }}">&minus;</button>
                <input type="number" name="qty[{{ $c['key'] }}]" value="{{ $val }}" min="0" max="{{ min($c['left'], $config['maxPerOrder']) }}" inputmode="numeric" aria-label="{{ __('Jumlah :name', ['name' => $c['label']]) }}">
                <button type="button" class="fx-plus" aria-label="{{ __('Tambah :name', ['name' => $c['label']]) }}">+</button>
              </div>
            @endif
            <div class="fx-meta">
              @if ($c['status'] === 'closed')<span class="fx-chip fx-closed">{{ __('Ditutup') }}</span>
              @elseif ($c['status'] === 'soldout')<span class="fx-chip fx-out">{{ __('Habis') }}</span>
              @else
                @if ($c['low'])<span class="fx-chip fx-hot">{{ __('Hampir habis') }}</span>@endif
                <span>{{ $c['closesLabel'] ? __('Ditutup :time WIB', ['time' => $c['closesLabel']]) : __('Dijual sampai kuota habis') }}</span>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </section>

    <section class="tk-card" id="buyer">
      <h2>{{ __('Data pemesan') }}</h2>
      <label class="tk-field"><span>{{ __('Nama') }}</span><input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
      <label class="tk-field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" inputmode="email"></label>
      <label class="tk-field"><span>{{ __('Nomor HP (WhatsApp)') }}</span><input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx"></label>
      @if ($config['note'])<div class="tk-note">{!! nl2br(e($config['note'])) !!}</div>@endif
      <p class="tk-muted small">{{ __('E-tiket dikirim ke email dan bisa dibuka lagi lewat link di email.') }}@if ($paid) {{ __('Tiket ditahan :n menit sampai pembayaran selesai.', ['n' => \App\Support\Ticketing::HOLD_MINUTES]) }}@endif</p>
    </section>

    <div class="tk-bar" id="bar">
      <div class="tk-bar-info">
        <strong id="barCount">{{ __('Belum ada tiket') }}</strong>
        <span id="barDetail"></span>
      </div>
      <button class="tk-btn" type="submit" id="submitBtn">{{ $paid ? __('Lanjut bayar') : __('Daftar') }}</button>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  window.I18N = @json(\App\Support\Lang::js('ticket'));
  window.FESTIVAL = { max: {{ $config['maxPerOrder'] }}, paid: {{ $paid ? 'true' : 'false' }}, cats: @json($catData) };
</script>
<script src="{{ asset('assets/js/festival.js') }}?v={{ filemtime(public_path('assets/js/festival.js')) }}"></script>
@endpush
