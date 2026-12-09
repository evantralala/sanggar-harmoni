@extends('tickets.layout')
@section('title', __('Tiket'))
@section('body')
  <div class="tk-empty">
    <em>{{ __('Tiket belum tersedia') }}</em>
    <p>{{ __('Pemesanan tiket sedang ditutup.') }}</p>
    <a class="tk-btn ghost" href="{{ route('home') }}">{{ __('Kembali ke halaman acara') }}</a>
  </div>
@endsection
