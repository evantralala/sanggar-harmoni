@extends('admin.layout')
@section('title', __('Iklan pop-up'))

@push('head')
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $kind = old('kind', $popup['kind']);
  $tpl = old('template', $popup['template']);
  $fields = old('fields', $popup['fields']);
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page narrow">
  @include('admin.partials.alerts')

  <a class="btn small ghost back-link" href="{{ route('admin.events') }}">{{ __('Event') }}</a>
  <h1 class="page-title"><em>{{ __('Iklan pop-up') }}</em></h1>

  <form class="card" method="POST" action="{{ route('admin.popup.update') }}" enctype="multipart/form-data"
        x-data="{ kind: @js($kind), tpl: @js($tpl), file: '', remove: false, img: @js($popup['image']) }">
    @csrf
    <label class="switch"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $popup['enabled']))><span></span> {{ __('Tampilkan di beranda') }}</label>
    <p class="muted small popup-hint">{{ __('Muncul setiap beranda dibuka atau dimuat ulang. Pengunjung bisa menutupnya.') }}</p>

    <div class="field">
      <span>{{ __('Isi iklan') }}</span>
      <div class="type-seg">
        <label :class="{ on: kind === 'image' }"><input type="radio" name="kind" value="image" x-model="kind"><b>{{ __('Gambar atau GIF') }}</b><small>{{ __('Upload sendiri') }}</small></label>
        <label :class="{ on: kind === 'template' }"><input type="radio" name="kind" value="template" x-model="kind"><b>{{ __('Template') }}</b><small>{{ __('Isi teks saja') }}</small></label>
      </div>
    </div>

    <div x-show="kind === 'image'">
      <div class="field">
        <span>{{ __('Gambar') }}</span>
        <div class="popup-img">
          <img x-show="(file || img) && !remove" :src="file || img" alt="">
          <div class="popup-img-actions">
            <label class="btn small">
              <span x-text="(file || img) && !remove ? {{ Js::from(__('Ganti gambar')) }} : {{ Js::from(__('Pilih gambar')) }}"></span>
              <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" hidden @change="const f = $event.target.files[0]; file = f ? URL.createObjectURL(f) : ''; remove = false">
            </label>
            <button type="button" class="btn small ghost" x-show="(file || img) && !remove" @click="remove = true; file = ''; $root.querySelector('input[name=image]').value = ''">{{ __('Hapus') }}</button>
            <input type="hidden" name="removeImage" :value="remove ? 1 : 0">
            <small class="muted">{{ __('JPG, PNG, WebP, atau GIF. Maks 5 MB.') }}</small>
          </div>
        </div>
      </div>
      <label class="field"><span>{{ __('Teks tombol') }} <i class="opt">{{ __('(opsional)') }}</i></span><input name="button" value="{{ old('button', $popup['button']) }}" maxlength="40" placeholder="{{ __('mis. Lihat promo') }}"></label>
    </div>

    <div x-show="kind === 'template'" x-cloak>
      <div class="field">
        <span>{{ __('Template') }}</span>
        <div class="pp-cards">
          @foreach (\App\Support\Popup::TEMPLATES as $key => $label)
            <label class="pp-card" :class="{ on: tpl === '{{ $key }}' }"><input type="radio" name="template" value="{{ $key }}" x-model="tpl"><span class="pp-thumb"><iframe src="{{ route('admin.popup.thumb', $key) }}" title="{{ __($label) }}" tabindex="-1" loading="lazy" aria-hidden="true"></iframe></span><b>{{ __($label) }}</b></label>
          @endforeach
        </div>
      </div>
      @foreach (\App\Support\Popup::TEMPLATES as $key => $label)
        @php $f = $fields[$key] ?? []; $n = "fields[$key]"; @endphp
        <div x-show="tpl === '{{ $key }}'" @if ($key !== $tpl) x-cloak @endif>
          @if ($key === 'promo')
            <div class="grid">
              <label class="field"><span>{{ __('Label atas') }}</span><input name="{{ $n }}[tag]" value="{{ $f['tag'] ?? '' }}" maxlength="40"></label>
              <label class="field"><span>{{ __('Angka besar') }}</span><input name="{{ $n }}[big]" value="{{ $f['big'] ?? '' }}" maxlength="12"></label>
            </div>
            <label class="field"><span>{{ __('Teks di bawah angka') }}</span><input name="{{ $n }}[sub]" value="{{ $f['sub'] ?? '' }}" maxlength="30"></label>
          @else
            <label class="field"><span>{{ __('Label atas') }}</span><input name="{{ $n }}[tag]" value="{{ $f['tag'] ?? '' }}" maxlength="40"></label>
          @endif
          <div class="grid">
            <label class="field"><span>{{ __('Judul') }}</span><input name="{{ $n }}[title]" value="{{ $f['title'] ?? '' }}" maxlength="60"></label>
            <label class="field"><span>{{ __('Judul miring') }}</span><input name="{{ $n }}[accent]" value="{{ $f['accent'] ?? '' }}" maxlength="60"></label>
          </div>
          <label class="field"><span>{{ $key === 'info' ? __('Poin info (satu per baris)') : __('Teks') }}</span><textarea name="{{ $n }}[text]" rows="3" maxlength="400">{{ $f['text'] ?? '' }}</textarea></label>
          @if ($key === 'promo')
            <label class="field"><span>{{ __('Kode promo') }} <i class="opt">{{ __('(opsional)') }}</i></span><input name="{{ $n }}[code]" value="{{ $f['code'] ?? '' }}" maxlength="30"></label>
          @endif
          @if ($key === 'next')
            <div class="grid">
              <label class="field"><span>{{ __('Tanggal') }}</span><input name="{{ $n }}[date]" value="{{ $f['date'] ?? '' }}" maxlength="60"></label>
              <label class="field"><span>{{ __('Jam') }}</span><input name="{{ $n }}[time]" value="{{ $f['time'] ?? '' }}" maxlength="30"></label>
            </div>
          @endif
          <label class="field"><span>{{ __('Teks tombol') }}</span><input name="{{ $n }}[button]" value="{{ $f['button'] ?? '' }}" maxlength="40"></label>
        </div>
      @endforeach
      <p class="muted small">{{ __('Warna dan huruf mengikuti tema event yang tayang.') }}</p>
    </div>

    <label class="field"><span>{{ __('Link tujuan') }} <i class="opt">{{ __('(opsional)') }}</i></span><input name="link" value="{{ old('link', $popup['link']) }}" maxlength="500" inputmode="url" placeholder="https://"></label>
    <p class="muted small popup-hint">{{ __('Tombol dan gambar membuka link ini di tab baru. Kalau kosong, tombol hanya menutup iklan.') }}</p>

    <div class="popup-actions">
      <button class="btn primary" type="submit">{{ __('Simpan') }}</button>
      <button class="btn ghost" type="submit" formaction="{{ route('admin.popup.preview') }}" formtarget="_blank">{{ __('Lihat contoh') }}</button>
    </div>
  </form>
</main>
@endsection
