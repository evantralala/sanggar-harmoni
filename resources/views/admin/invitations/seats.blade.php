@extends('admin.layout')
@section('title', __('Atur kursi') . ' ' . $guest->name)

@php
  $cats = collect($layout['categories'])->keyBy('key')->all();
  $takenMap = array_flip($taken);
  $mineMap = array_flip($mine);
  $pickText = [
      'count' => __(':n dari :m kursi dipilih', ['n' => '__N__', 'm' => $count]),
      'full' => __('Sudah :n kursi. Klik kursi terpilih untuk melepas.', ['n' => $count]),
  ];
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page narrow">
  @include('admin.partials.alerts')

  <a class="btn small ghost back-link" href="{{ route('admin.invitations', $concert) }}">{{ __('Undangan') }}</a>
  <h1 class="page-title"><em>{{ __('Atur kursi') }}</em></h1>

  <form method="POST" action="{{ route('admin.invitations.seats.save', $guest) }}" id="pickForm">
    @csrf
    <section class="card">
      <div class="pick-head">
        <strong>{{ $guest->name }}</strong>
        <span class="muted small">{{ __('Hadir :n orang. Pilih :n kursi di denah.', ['n' => $count]) }}</span>
        <span class="pick-count" id="pickCount"></span>
      </div>
    </section>

    <section class="card">
      <h3 class="tight">{{ __('Denah') }}</h3>
      <div class="admin-seatmap">
        <div class="venue-stage">{{ in_array(trim($layout['stage']), ['', 'Panggung'], true) ? __('Panggung') : $layout['stage'] }}</div>
        <div class="venue-scroll">
          <div class="venue-grid small-grid" style="--cols: {{ $layout['cols'] }}">
            @foreach ($grid as $row)
              <div class="vrow">
                <span class="row-label">{{ $row['label'] }}</span>
                @foreach ($row['seats'] as $seat)
                  @if ($seat === null)
                    <span class="vcell void"></span>
                  @else
                    @php $cc = $cats[$seat['category']]['color'] ?? '#888888'; $isTaken = isset($takenMap[$seat['id']]); @endphp
                    <button type="button" class="vcell {{ $isTaken ? 'taken' : '' }} {{ isset($mineMap[$seat['id']]) ? 'pick' : '' }}" data-seat="{{ $seat['id'] }}" style="--c: {{ $cc }}; --fg: {{ \App\Support\ConcertDefaults::onColor($cc) }}" title="{{ $seat['id'] }}" @disabled($isTaken) aria-pressed="{{ isset($mineMap[$seat['id']]) ? 'true' : 'false' }}">{{ preg_replace('/^[A-Z]+/', '', $seat['id']) }}</button>
                  @endif
                @endforeach
              </div>
            @endforeach
          </div>
        </div>
        <p class="seat-key"><span><i class="pick"></i>{{ __('Dipilih') }}</span><span><i></i>{{ __('Terisi') }}</span><span><i class="free"></i>{{ __('Tersedia') }}</span></p>
      </div>
    </section>

    <div id="pickInputs"></div>
    <div class="pick-actions">
      <button class="btn primary" type="submit">{{ __('Simpan kursi') }}</button>
      <button class="btn ghost" type="button" id="pickClear">{{ __('Kosongkan') }}</button>
    </div>
  </form>
</main>

<script>
  (function () {
    var max = {{ $count }};
    var T = @json($pickText);
    var form = document.getElementById('pickForm');
    var out = document.getElementById('pickInputs');
    var label = document.getElementById('pickCount');
    var picked = Array.prototype.slice.call(form.querySelectorAll('.vcell.pick')).map(function (b) { return b.dataset.seat; });
    function render() {
      form.querySelectorAll('button.vcell').forEach(function (b) {
        var on = picked.indexOf(b.dataset.seat) !== -1;
        b.classList.toggle('pick', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      var all = Array.prototype.map.call(form.querySelectorAll('button.vcell'), function (b) { return b.dataset.seat; });
      picked.sort(function (a, b) { return all.indexOf(a) - all.indexOf(b); });
      out.innerHTML = '';
      picked.forEach(function (s) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'seats[]'; i.value = s; out.appendChild(i); });
      label.textContent = T.count.replace('__N__', picked.length) + (picked.length ? ': ' + picked.join(', ') : '');
    }
    form.addEventListener('click', function (e) {
      var b = e.target.closest('button.vcell');
      if (!b || b.disabled) return;
      var s = b.dataset.seat, at = picked.indexOf(s);
      if (at !== -1) picked.splice(at, 1);
      else if (picked.length < max) picked.push(s);
      else { label.textContent = T.full; return; }
      render();
    });
    document.getElementById('pickClear').addEventListener('click', function () { picked = []; render(); });
    render();
  })();
</script>
@endsection
