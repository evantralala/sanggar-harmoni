@extends('tickets.layout')
@section('title', 'Tiket')
@section('body')
  <div class="tk-empty">
    <em>Tiket belum tersedia</em>
    <p>Pemesanan tiket sedang ditutup.</p>
    <a class="tk-btn ghost" href="{{ route('home') }}">Kembali ke halaman acara</a>
  </div>
@endsection
