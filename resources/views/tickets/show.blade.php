@extends('tickets.layout')
@section('title', \App\Support\Ticketing::buttonLabel($config))
@php
  $cats = collect($layout['categories'])->keyBy('key')->all();
  $takenMap = array_flip($taken);
  $paid = $config['mode'] === 'paid';
  $counts = \App\Support\Seating::countByCategory($layout);
  $catData = [];
  foreach ($layout['categories'] as $c) {
      $catData[$c['key']] = ['label' => $c['label'], 'price' => $paid ? ($config['prices'][$c['key']] ?? 0) : 0];
  }
@endphp
@section('body')
  @include('tickets.partials.event-head')

  <form method="POST" action="{{ route('tickets.store') }}" id="orderForm" novalidate>
    @csrf
    @if ($errors->any())<p class="tk-alert">{{ $errors->first() }}</p>@endif

    <section class="tk-card">
      <h2>Pilih kursi</h2>
      <p class="tk-muted">Maksimal {{ $config['maxPerOrder'] }} kursi per pesanan.</p>
      <ul class="legend">
        @foreach ($layout['categories'] as $c)
          @if (($counts[$c['key']] ?? 0) > 0)
            <li><i style="--c: {{ $c['color'] }}"></i><b>{{ $c['label'] }}</b><span>{{ $paid ? \App\Support\Ticketing::rupiah($config['prices'][$c['key']] ?? 0) : 'Gratis' }}</span></li>
          @endif
        @endforeach
        <li><i class="is-on"></i><span>Pilihanmu</span></li>
        <li><i class="is-taken"></i><span>Sudah dipesan</span></li>
      </ul>
      @include('tickets.partials.seatmap', ['mapId' => 'seatMap'])
    </section>

    <section class="tk-card" id="buyer">
      <h2>Data pemesan</h2>
      <label class="tk-field"><span>Nama</span><input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
      <label class="tk-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" inputmode="email"></label>
      <label class="tk-field"><span>Nomor HP (WhatsApp)</span><input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx"></label>
      @if ($config['note'])<div class="tk-note">{!! nl2br(e($config['note'])) !!}</div>@endif
      <p class="tk-muted small">E-tiket dikirim ke email dan bisa dibuka lagi lewat link di email.@if ($paid) Kursi ditahan {{ \App\Support\Ticketing::HOLD_MINUTES }} menit sampai pembayaran selesai.@endif</p>
    </section>

    <div id="seatInputs"></div>

    <div class="tk-bar" id="bar">
      <div class="tk-bar-info">
        <strong id="barSeats">Belum ada kursi</strong>
        <span id="barTotal"></span>
      </div>
      <button class="tk-btn" type="submit" id="submitBtn" disabled>{{ $paid ? 'Lanjut bayar' : 'Pesan' }}</button>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  window.TICKET = {
    max: {{ $config['maxPerOrder'] }},
    paid: {{ $paid ? 'true' : 'false' }},
    cats: @json($catData),
    selected: @json(array_values(array_filter((array) old('seats', []), 'is_string')))
  };
</script>
<script src="{{ asset('assets/js/tiket.js') }}?v={{ filemtime(public_path('assets/js/tiket.js')) }}"></script>
@endpush
