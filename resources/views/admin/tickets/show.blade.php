@extends('admin.layout')
@section('title', __('Tiket') . ' ' . $concert->label())

@push('head')
  <script src="{{ asset('assets/admin/tiket-admin.js') }}?v={{ filemtime(public_path('assets/admin/tiket-admin.js')) }}"></script>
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
  $isFest = $config['type'] === 'festival';
  $used = \App\Support\Ticketing::festivalUsed($concert);
  $catRows = collect(old('categories', $config['categories']))->values()->map(fn ($c) => [
      'key' => (string) ($c['key'] ?? ''),
      'label' => (string) ($c['label'] ?? ''),
      'price' => (string) ($c['price'] ?? '0'),
      'quota' => (string) ($c['quota'] ?? '0'),
      'closesAt' => (string) ($c['closesAt'] ?? ''),
      'active' => (bool) ($c['active'] ?? false),
      'used' => $used[$c['key'] ?? ''] ?? 0,
  ])->all();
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
      @if (!$isFest)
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
      @endif

      <form method="POST" action="{{ route('admin.tickets.update', $concert) }}" class="card" x-data="festivalAdmin({ type: @js(old('type', $config['type'])), mode: @js($config['mode']), map: @js($config['showMap']), open: @js($config['open']), cats: @js($catRows) })">
        @csrf
        <h3 class="tight">{{ __('Pengaturan') }}</h3>
        <label class="switch"><input type="checkbox" name="enabled" value="1" @checked($config['enabled'])><span></span> {{ __('Fitur tiket aktif') }}</label>

        <div class="field">
          <span>{{ __('Jenis event') }}</span>
          <div class="type-seg" role="radiogroup">
            <label :class="{ on: type === 'seated' }"><input type="radio" name="type" value="seated" x-model="type" @disabled($hasOrders && $isFest)><b>{{ __('Konser') }}</b><small>{{ __('Pilih kursi di denah') }}</small></label>
            <label :class="{ on: type === 'festival' }"><input type="radio" name="type" value="festival" x-model="type" @disabled($hasOrders && !$isFest)><b>{{ __('Festival') }}</b><small>{{ __('Berdiri, tanpa denah') }}</small></label>
          </div>
          @if ($hasOrders)<small class="muted">{{ __('Jenis event dikunci karena sudah ada pesanan aktif.') }}</small>@endif
        </div>

        <label class="switch" x-show="type === 'seated'"><input type="checkbox" name="showMap" value="1" x-model="map" @change="if (!map) open = false" @checked($config['showMap'])><span></span> {{ __('Tampilkan denah') }}</label>
        <label class="switch"><input type="checkbox" name="open" value="1" x-model="open" @change="if (open && type === 'seated') map = true" @checked($config['open'])><span></span> {{ __('Pemesanan dibuka') }}</label>
        <label class="switch" x-show="type === 'festival'" x-cloak><input type="checkbox" :checked="mode === 'paid'" @change="mode = $event.target.checked ? 'paid' : 'free'"><span></span> {{ __('Tiket berbayar (Midtrans)') }}</label>
        <input type="hidden" name="mode" :value="mode" :disabled="type !== 'festival'">
        <label class="field" x-show="type === 'seated' && map && !open" x-cloak><span>{{ __('Catatan di atas denah') }}</span><textarea name="mapNote" rows="2" maxlength="500" placeholder="{{ __('Tiket dijual di tempat') }}">{{ $config['mapNote'] }}</textarea></label>
        <div class="field" x-show="type === 'seated' && map" x-cloak>
          <span>{{ __('Keterangan denah') }}</span>
          <textarea name="mapInfo" rows="2" maxlength="500" placeholder="{{ __('Penonton yang tidak mendapat kursi tetap bisa menonton sambil berdiri.') }}">{{ $config['mapInfo'] }}</textarea>
          <div class="radio-row">
            <label><input type="radio" name="mapInfoPos" value="top" @checked($config['mapInfoPos'] === 'top')> {{ __('Di atas denah') }}</label>
            <label><input type="radio" name="mapInfoPos" value="bottom" @checked($config['mapInfoPos'] === 'bottom')> {{ __('Di bawah denah') }}</label>
          </div>
        </div>

        <div class="radio-row" x-show="type === 'seated'">
          <label><input type="radio" name="mode" value="free" x-model="mode" :disabled="type !== 'seated'"> {{ __('Gratis') }}</label>
          <label><input type="radio" name="mode" value="paid" x-model="mode" :disabled="type !== 'seated'"> {{ __('Berbayar') }}</label>
        </div>

        <div x-show="mode === 'paid'" x-cloak>
          @if (!$gatewayReady)
            <p class="alert error small-alert">{{ __('Kunci Midtrans belum diisi di .env, pemesanan berbayar belum bisa dibuka.') }}</p>
          @elseif (!$production)
            <p class="alert warn small-alert">{{ __('Midtrans mode Sandbox (uji coba). Pembayaran tidak sungguhan.') }}</p>
          @endif
          @if ($layout)
            <div class="price-list" x-show="type === 'seated'">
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
          <label class="field"><span x-text="type === 'festival' ? {{ Js::from(__('Maks per pesanan')) }} : {{ Js::from(__('Maks kursi per pesanan')) }}">{{ $isFest ? __('Maks per pesanan') : __('Maks kursi per pesanan') }}</span><input type="number" name="maxPerOrder" min="1" max="{{ \App\Support\Ticketing::MAX_PER_ORDER }}" value="{{ $config['maxPerOrder'] }}"></label>
          <label class="field"><span>{{ __('Teks tombol') }}</span><input name="buttonLabel" maxlength="30" value="{{ $config['buttonLabel'] }}" :placeholder="mode === 'paid' ? {{ Js::from(__('Beli tiket')) }} : (type === 'festival' ? {{ Js::from(__('Daftar')) }} : {{ Js::from(__('Pesan tiket')) }})"></label>
        </div>
        <div class="fest-cats" x-show="type === 'festival'" x-cloak>
          <h3 class="tight">{{ __('Kategori tiket') }}</h3>
          <template x-for="(c, i) in cats" :key="c.uid">
            <div class="fest-cat">
              <div class="fest-cat-head">
                <b x-text="c.label || {{ Js::from(__('Kategori baru')) }}"></b>
                <button type="button" class="icon-btn" @click="remove(i)" :disabled="c.used > 0" :title="c.used > 0 ? {{ Js::from(__('Sudah ada tiket di kategori ini')) }} : {{ Js::from(__('Hapus')) }}" aria-label="{{ __('Hapus') }}">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
              </div>
              <input type="hidden" :name="`categories[${i}][key]`" :value="c.key">
              <label class="field"><span>{{ __('Nama kategori') }}</span><input :name="`categories[${i}][label]`" x-model="c.label" maxlength="60" :disabled="type !== 'festival'"></label>
              <label class="field" x-show="mode === 'paid'"><span>{{ __('Harga') }}</span><div class="rp"><em>Rp</em><input :name="`categories[${i}][price]`" x-model="c.price" inputmode="numeric" :disabled="type !== 'festival'"></div></label>
              <label class="field"><span>{{ __('Kuota') }}</span><input type="number" min="0" :name="`categories[${i}][quota]`" x-model="c.quota" :disabled="type !== 'festival'"></label>
              <small class="muted" x-show="c.used > 0" x-text="{{ Js::from(__(':n tiket sudah dipesan')) }}.replace(':n', c.used)"></small>
              <label class="field"><span>{{ __('Tutup otomatis (WIB, opsional)') }}</span><input type="datetime-local" :name="`categories[${i}][closesAt]`" x-model="c.closesAt" :disabled="type !== 'festival'"></label>
              <label class="switch"><input type="checkbox" :name="`categories[${i}][active]`" value="1" x-model="c.active" :disabled="type !== 'festival'"><span></span> {{ __('Dijual') }}</label>
            </div>
          </template>
          <button type="button" class="btn small add" @click="add()">{{ __('+ Tambah kategori') }}</button>
        </div>

        <label class="field"><span>{{ __('Catatan untuk pemesan') }}</span><textarea name="note" rows="3" maxlength="2000">{{ $config['note'] }}</textarea></label>
        <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
      </form>
    </div>

    <div>
      <section class="card">
        <h3 class="tight">{{ __('Ringkasan') }}</h3>
        @if ($isFest)
          @if ($summary['rows'])
          <table class="mini-table fest-sum">
            <thead><tr><th>{{ __('Kategori') }}</th><th>{{ __('Kuota') }}</th><th>{{ __('Terjual') }}</th><th>{{ __('Sisa') }}</th><th>{{ __('Masuk') }}</th></tr></thead>
            <tbody>
              @foreach ($summary['rows'] as $r)
                <tr><td>{{ $r['label'] }}</td><td>{{ number_format($r['capacity'], 0, ',', '.') }}</td><td>{{ number_format($r['sold'], 0, ',', '.') }}</td><td>{{ number_format($r['left'], 0, ',', '.') }}</td><td>{{ number_format($r['inside'], 0, ',', '.') }}</td></tr>
              @endforeach
              <tr class="total"><td>{{ __('Total') }}</td><td>{{ number_format($totalCap, 0, ',', '.') }}</td><td>{{ number_format($totalSold, 0, ',', '.') }}</td><td>{{ number_format(array_sum(array_column($summary['rows'], 'left')), 0, ',', '.') }}</td><td>{{ number_format($totalInside, 0, ',', '.') }}</td></tr>
            </tbody>
          </table>
          @else
            <p class="muted small">{{ __('Belum ada kategori tiket.') }}</p>
          @endif
          @if ($config['mode'] === 'paid' || $totalAmount > 0)<p class="muted small">{{ __('Pendapatan :amount', ['amount' => \App\Support\Ticketing::rupiah($totalAmount)]) }}</p>@endif
          @if ($summary['pending'])<p class="muted small">{{ __(':n tiket sedang ditahan menunggu pembayaran.', ['n' => $summary['pending']]) }}</p>@endif
        @else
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
        @endif
      </section>

      @if ($layout && !$isFest)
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
              <span>@if ($o->isFestival()){{ $o->seatList() }}@elseif (count($o->seats ?? []) > 1){{ __('Kursi :seats', ['seats' => $o->seatList()]) }}@else{{ __('Kursi :seat', ['seat' => $o->seatList()]) }}@endif</span>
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
                <form method="POST" action="{{ route('admin.orders.cancel', $o) }}" onsubmit="return confirm({{ Js::from(($o->isFestival() ? __('Batalkan pesanan :code? Tiket akan dilepas.', ['code' => $o->code]) : __('Batalkan pesanan :code? Kursi akan dilepas.', ['code' => $o->code])) . ($o->status === 'paid' ? ' ' . __('Pengembalian dana dilakukan manual.') : '')) }})">
                  @csrf<button type="submit" class="danger">{{ __('Batalkan') }}</button>
                </form>
              @endif
              @if ($o->isDeletable())
                <button type="button" class="danger" data-delete-order="{{ route('admin.orders.destroy', [$concert, $o]) }}" data-title="{{ __('Hapus pesanan :code?', ['code' => $o->code]) }}" data-name="{{ $o->name }}" data-detail="{{ $o->statusLabel() }}, {{ $o->isFestival() ? $o->seatList() : (count($o->seats ?? []) > 1 ? __('Kursi :seats', ['seats' => $o->seatList()]) : __('Kursi :seat', ['seat' => $o->seatList()])) }}">{{ __('Hapus pesanan ini') }}</button>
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

  <dialog id="deleteOrder" class="dialog" aria-labelledby="deleteOrderTitle">
    <form class="card" method="POST" action="">
      @csrf
      <h3 id="deleteOrderTitle"></h3>
      <p class="del-who"><strong></strong><br><span class="muted small"></span></p>
      <p class="muted small">{{ __('E-tiket jadi tidak berlaku dan kursinya kosong lagi. Tidak bisa dibatalkan.') }}</p>
      <div class="dialog-actions">
        <button class="btn ghost" type="button" onclick="this.closest('dialog').close()">{{ __('Batal') }}</button>
        <button class="btn danger" type="submit">{{ __('Hapus') }}</button>
      </div>
    </form>
  </dialog>
  <script>
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-delete-order]');
      if (!b) return;
      var d = document.getElementById('deleteOrder');
      d.querySelector('form').action = b.dataset.deleteOrder;
      d.querySelector('h3').textContent = b.dataset.title;
      d.querySelector('.del-who strong').textContent = b.dataset.name;
      d.querySelector('.del-who span').textContent = b.dataset.detail;
      var m = b.closest('details');
      if (m) m.removeAttribute('open');
      d.showModal();
    });
  </script>

  @php $orderCount = $concert->orders()->where('mode', '!=', 'invite')->count(); @endphp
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
