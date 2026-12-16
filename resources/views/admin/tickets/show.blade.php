@extends('admin.layout')
@section('title', __('Tiket') . ' ' . $concert->label())

@push('head')
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $layout = $config['layout'];
  $cats = $layout ? collect($layout['categories'])->keyBy('key')->all() : [];
  $takenMap = array_flip($taken);
  $totalSold = array_sum(array_column($summary['rows'], 'sold'));
  $totalCap = array_sum(array_column($summary['rows'], 'capacity'));
  $totalAmount = array_sum(array_column($summary['rows'], 'amount'));
  $totalInside = array_sum(array_column($summary['rows'], 'inside'));
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')

  <div class="page-head">
    <div>
      <a class="back" href="{{ route('admin.events') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ $concert->label() }}</span>
      </a>
      <h1 class="page-title"><em>{{ __('Tiket') }}</em></h1>
    </div>
    <div class="head-actions">
      @if ($config['enabled'])<a class="btn ghost" href="{{ route('admin.checkin', $concert) }}">{{ __('Check-in') }}</a>@endif
      <a class="btn ghost" href="{{ route('admin.tickets.export', $concert) }}">{{ __('Unduh CSV') }}</a>
    </div>
  </div>

  <div class="ticket-layout">
    <div>
      <section class="card">
        <h3 class="tight">{{ __('Denah kursi') }}</h3>
        @if ($layout)
          <p class="muted small">{{ __('Dipakai:') }} <b>{{ $config['venueName'] ?: __('Denah kursi') }}</b>, {{ $totalCap }} {{ __('kursi.') }}</p>
        @else
          <p class="muted small">{{ __('Belum ada denah untuk event ini.') }}</p>
        @endif
        @if ($venues->isEmpty())
          <a class="btn small add" href="{{ route('admin.venues') }}">{{ __('+ Buat denah dulu') }}</a>
        @elseif ($hasOrders)
          <p class="muted small">{{ __('Denah dikunci karena sudah ada pesanan aktif.') }}</p>
        @else
          <form method="POST" action="{{ route('admin.tickets.venue', $concert) }}" class="inline-form">
            @csrf
            <select name="venue_id" required>
              <option value="">{{ __('Pilih denah') }}</option>
              @foreach ($venues as $v)<option value="{{ $v->id }}" @selected($config['venueId'] === $v->id)>{{ $v->name }}</option>@endforeach
            </select>
            <button class="btn small" type="submit">{{ $layout ? __('Ganti') : __('Pakai') }}</button>
          </form>
          @if ($layout)<p class="muted small">{{ __('Denah disalin ke event ini. Perubahan denah di menu Denah baru berlaku setelah dipilih lagi di sini.') }}</p>@endif
        @endif
      </section>

      <form method="POST" action="{{ route('admin.tickets.update', $concert) }}" class="card" x-data="{ mode: @js($config['mode']), map: @js($config['showMap']), open: @js($config['open']) }">
        @csrf
        <h3 class="tight">{{ __('Pengaturan') }}</h3>
        <label class="switch"><input type="checkbox" name="enabled" value="1" @checked($config['enabled'])><span></span> {{ __('Fitur tiket aktif') }}</label>
        <label class="switch"><input type="checkbox" name="showMap" value="1" x-model="map" @change="if (!map) open = false" @checked($config['showMap'])><span></span> {{ __('Tampilkan denah') }}</label>
        <label class="switch"><input type="checkbox" name="open" value="1" x-model="open" @change="if (open) map = true" @checked($config['open'])><span></span> {{ __('Pemesanan dibuka') }}</label>
        <label class="field" x-show="map && !open" x-cloak><span>{{ __('Catatan di atas denah') }}</span><textarea name="mapNote" rows="2" maxlength="500" placeholder="{{ __('Tiket dijual di tempat') }}">{{ $config['mapNote'] }}</textarea></label>

        <div class="radio-row">
          <label><input type="radio" name="mode" value="free" x-model="mode"> {{ __('Gratis') }}</label>
          <label><input type="radio" name="mode" value="paid" x-model="mode"> {{ __('Berbayar') }}</label>
        </div>

        <div x-show="mode === 'paid'" x-cloak>
          @if (!$gatewayReady)
            <p class="alert error small-alert">{{ __('Kunci Midtrans belum diisi di .env, pemesanan berbayar belum bisa dibuka.') }}</p>
          @elseif (!$production)
            <p class="alert warn small-alert">{{ __('Midtrans mode Sandbox (uji coba). Pembayaran tidak sungguhan.') }}</p>
          @endif
          @if ($layout)
            <div class="price-list">
              @foreach ($layout['categories'] as $c)
                <label class="field price-field">
                  <span><i class="dot" style="--c: {{ $c['color'] }}"></i>{{ $c['label'] }}</span>
                  <div class="rp"><em>Rp</em><input name="prices[{{ $c['key'] }}]" inputmode="numeric" value="{{ $config['prices'][$c['key']] ?? 0 }}"></div>
                </label>
              @endforeach
            </div>
          @endif
        </div>

        <div class="field" x-show="mode === 'paid'" x-cloak>
          <span>{{ __('Cara bayar yang ditampilkan') }}</span>
          <div class="check-row">
            @foreach (\App\Support\Ticketing::PAY_LABELS as $key => [$label])
              <label><input type="checkbox" name="methods[]" value="{{ $key }}" @checked(in_array($key, $config['methods'], true))> {{ __($label) }}</label>
            @endforeach
          </div>
          <small class="muted">{{ __('Centang hanya yang sudah aktif di Snap Preferences Midtrans.') }}</small>
        </div>

        <div class="grid">
          <label class="field"><span>{{ __('Maks kursi per pesanan') }}</span><input type="number" name="maxPerOrder" min="1" max="{{ \App\Support\Ticketing::MAX_PER_ORDER }}" value="{{ $config['maxPerOrder'] }}"></label>
          <label class="field"><span>{{ __('Teks tombol') }}</span><input name="buttonLabel" maxlength="30" value="{{ $config['buttonLabel'] }}" :placeholder="mode === 'paid' ? {{ Js::from(__('Beli tiket')) }} : {{ Js::from(__('Pesan tiket')) }}"></label>
        </div>
        <label class="field"><span>{{ __('Catatan untuk pemesan') }}</span><textarea name="note" rows="3" maxlength="2000">{{ $config['note'] }}</textarea></label>
        <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
      </form>
    </div>

    <div>
      <section class="card">
        <h3 class="tight">{{ __('Ringkasan') }}</h3>
        <div class="stat-row">
          <div><strong>{{ $totalSold }}</strong><span>{{ __('dari') }} {{ $totalCap }} {{ __('kursi') }}</span></div>
          <div><strong>{{ $totalInside }}</strong><span>{{ __('sudah masuk') }}</span></div>
          @if ($config['mode'] === 'paid' || $totalAmount > 0)<div class="wide"><strong>{{ \App\Support\Ticketing::rupiah($totalAmount) }}</strong><span>{{ __('pendapatan') }}</span></div>@endif
        </div>
        @if ($summary['rows'])
          <table class="mini-table">
            <tbody>
              @foreach ($summary['rows'] as $r)
                <tr>
                  <td><i class="dot" style="--c: {{ $r['color'] }}"></i>{{ $r['label'] }}</td>
                  <td>{{ $r['sold'] }}/{{ $r['capacity'] }}</td>
                  @if ($config['mode'] === 'paid' || $totalAmount > 0)<td>{{ \App\Support\Ticketing::rupiah($r['amount']) }}</td>@endif
                </tr>
              @endforeach
            </tbody>
          </table>
        @endif
        @if ($summary['pending'])<p class="muted small">{{ $summary['pending'] }} {{ __('kursi sedang ditahan menunggu pembayaran.') }}</p>@endif
      </section>

      @if ($layout)
        <section class="card">
          <h3 class="tight">{{ __('Kursi terisi') }}</h3>
          <div class="admin-seatmap">
            <div class="venue-stage">{{ $layout['stage'] ?: __('Panggung') }}</div>
            <div class="venue-scroll">
              <div class="venue-grid small-grid" style="--cols: {{ $layout['cols'] }}">
                @foreach ($grid as $row)
                  <div class="vrow">
                    <span class="row-label">{{ $row['label'] }}</span>
                    @foreach ($row['seats'] as $seat)
                      @if ($seat === null)
                        <span class="vcell void"></span>
                      @else
                        @php $cc = $cats[$seat['category']]['color'] ?? '#888888'; @endphp
                        <span class="vcell {{ isset($takenMap[$seat['id']]) ? 'taken' : '' }}" style="--c: {{ $cc }}; --fg: {{ \App\Support\ConcertDefaults::onColor($cc) }}" title="{{ $seat['id'] }}">{{ preg_replace('/^[A-Z]+/', '', $seat['id']) }}</span>
                      @endif
                    @endforeach
                  </div>
                @endforeach
              </div>
            </div>
            <p class="seat-key"><span><i></i>{{ __('Terisi') }}</span><span><i class="free"></i>{{ __('Tersedia') }}</span></p>
          </div>
        </section>
      @endif
    </div>
  </div>

  <section class="card">
    <div class="orders-head">
      <h3 class="tight">{{ __('Pesanan') }}</h3>
      <form method="GET" class="inline-form">
        <select name="status" onchange="this.form.submit()">
          <option value="">{{ __('Semua status') }}</option>
          @foreach (\App\Support\Ticketing::STATUS_LABELS as $k => $label)<option value="{{ $k }}" @selected($status === $k)>{{ __($label) }}</option>@endforeach
        </select>
        <input name="q" value="{{ $search }}" placeholder="{{ __('Cari kode, nama, email, HP') }}">
        <button class="btn small" type="submit">{{ __('Cari') }}</button>
      </form>
    </div>

    <div class="orders">
      @forelse ($orders as $o)
        <article class="order-row">
          <div class="order-main">
            <div class="order-title"><strong>{{ $o->name }}</strong><span class="status-chip s-{{ $o->status }}">{{ $o->statusLabel() }}</span></div>
            <p class="order-meta">
              <span>{{ $o->code }}</span>
              <span>{{ __('Kursi') }} {{ $o->seatList() }}</span>
              @if ($o->total > 0)<span>{{ \App\Support\Ticketing::rupiah($o->total) }}</span>@endif
            </p>
            <p class="order-meta faint">
              <span>{{ $o->email }}</span>
              <span>{{ $o->phone }}</span>
              <span>{{ $o->created_at->timezone(config('app.timezone'))->format('d/m H.i') }}</span>
            </p>
          </div>
          <details class="more">
            <summary class="btn small ghost" aria-label="{{ __('Lainnya') }}">•••</summary>
            <div class="more-menu">
              <a href="{{ $o->url() }}" target="_blank" rel="noopener">{{ __('Lihat e-tiket') }}</a>
              @if ($o->isValid())
                <form method="POST" action="{{ route('admin.orders.resend', $o) }}">@csrf<button type="submit">{{ __('Kirim ulang e-tiket') }}</button></form>
              @endif
              @if (in_array($o->status, ['pending', 'paid', 'confirmed'], true))
                <form method="POST" action="{{ route('admin.orders.cancel', $o) }}" onsubmit="return confirm({{ Js::from(__('Batalkan pesanan :code? Kursi akan dilepas.', ['code' => $o->code]) . ($o->status === 'paid' ? ' ' . __('Pengembalian dana dilakukan manual.') : '')) }})">
                  @csrf<button type="submit" class="danger">{{ __('Batalkan') }}</button>
                </form>
              @endif
            </div>
          </details>
        </article>
      @empty
        <p class="empty">{{ __('Belum ada pesanan.') }}</p>
      @endforelse
    </div>

    @if ($orders->hasPages())
      <nav class="pager">
        @if ($orders->previousPageUrl())<a class="btn small ghost" href="{{ $orders->previousPageUrl() }}">{{ __('Sebelumnya') }}</a>@endif
        <span class="muted small">{{ __('Halaman') }} {{ $orders->currentPage() }} {{ __('dari') }} {{ $orders->lastPage() }}</span>
        @if ($orders->nextPageUrl())<a class="btn small ghost" href="{{ $orders->nextPageUrl() }}">{{ __('Berikutnya') }}</a>@endif
      </nav>
    @endif
  </section>

  @php $orderCount = $concert->orders()->count(); @endphp
  <section class="card danger-card">
    <h3 class="tight">{{ __('Hapus pesanan') }}</h3>
    <p class="muted small">{{ __('Menghapus semua pesanan event ini. E-tiket jadi tidak berlaku dan kursi kosong lagi. Tidak bisa dibatalkan.') }}</p>
    <button class="btn danger" type="button" onclick="document.getElementById('deleteOrders').showModal()" @disabled($orderCount === 0)>{{ __('Hapus semua pesanan') }}</button>
  </section>

  <dialog id="deleteOrders" class="dialog" onclick="if (event.target === this) this.close()">
    <form class="card" method="POST" action="{{ route('admin.tickets.destroy-orders', $concert) }}">
      @csrf
      <h3>{{ __('Hapus :n pesanan?', ['n' => $orderCount]) }}</h3>
      <p class="muted small">{{ __('Ketik nama event :name untuk konfirmasi.', ['name' => $concert->label()]) }}</p>
      <label class="field"><input name="confirm" autocomplete="off" required aria-label="{{ __('Nama event') }}" data-match="{{ $concert->label() }}" oninput="this.form.querySelector('[type=submit]').disabled = this.value.trim() !== this.dataset.match"></label>
      <div class="dialog-actions">
        <button class="btn ghost" type="button" onclick="this.closest('dialog').close()">{{ __('Batal') }}</button>
        <button class="btn danger" type="submit" disabled>{{ __('Hapus') }}</button>
      </div>
    </form>
  </dialog>

  <script>
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
</main>
@endsection
