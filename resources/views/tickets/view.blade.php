@extends('tickets.layout')
@section('title', __('Lihat denah'))
@php
  $cats = collect($layout['categories'])->keyBy('key')->all();
  $takenMap = array_flip($taken);
  $paid = $config['mode'] === 'paid';
  $counts = \App\Support\Seating::countByCategory($layout);
@endphp
@section('body')
  @include('tickets.partials.event-head')

  <section class="tk-card">
    <h2>{{ __('Denah kursi') }}</h2>
    <p class="tk-muted">{{ __('Pemesanan online belum dibuka.') }}</p>
    @if ($config['mapNote'])<div class="tk-note tk-map-note">{!! nl2br(e($config['mapNote'])) !!}</div>@endif
    @if ($config['mapInfo'] && $config['mapInfoPos'] === 'top')<div class="tk-note tk-map-note">{!! nl2br(e($config['mapInfo'])) !!}</div>@endif
    <ul class="legend">
      @foreach ($layout['categories'] as $c)
        @if (($counts[$c['key']] ?? 0) > 0)
          @php $price = $paid ? ($config['prices'][$c['key']] ?? 0) : 0; @endphp
          <li><i style="--c: {{ $c['color'] }}"></i><b>{{ $c['label'] }}</b>@if ($price > 0)<span>{{ \App\Support\Ticketing::rupiah($price) }}</span>@endif</li>
        @endif
      @endforeach
      <li><i class="is-taken"></i><span>{{ __('Sudah dipesan') }}</span></li>
    </ul>
    @include('tickets.partials.seatmap', ['readonly' => true])
    @if ($config['mapInfo'] && $config['mapInfoPos'] === 'bottom')<div class="tk-note tk-map-note below">{!! nl2br(e($config['mapInfo'])) !!}</div>@endif
  </section>

  <a class="tk-btn ghost wide" href="{{ route('home') }}">{{ __('Kembali ke halaman acara') }}</a>
@endsection
