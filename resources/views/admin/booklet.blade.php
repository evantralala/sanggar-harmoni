@extends('admin.layout')
@section('title', __('Booklet'))

@push('head')
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $content = $concert->content();
  $web = collect($content['sections'])->keyBy('key');
  $hint = [];
  foreach (\App\Support\Booklet::SECTIONS as $key => $label) {
      $w = $web[$key] ?? null;
      $t = trim(($w['title'] ?? '') . ' ' . ($w['titleAccent'] ?? ''));
      $hint[$key] = ['label' => __($label), 'title' => $t !== '' ? $t : __($label), 'eyebrow' => trim($w['eyebrow'] ?? '')];
  }
  $swatch = [
      'maroon' => 'linear-gradient(165deg,#4a1019,#0d0405)',
      'majalah' => 'linear-gradient(#111 58%,#e2342d 58%)',
      'partitur' => 'repeating-linear-gradient(#f6f0e2 0 7px,#2a2118 7px 8px)',
      'scrapbook' => 'radial-gradient(#cdb68c 1px,transparent 1.3px) 0 0/7px 7px,#e8d9bd',
      'kaca' => 'conic-gradient(from 30deg,#b8323a 0 25%,#2b5fb0 0 45%,#2f8a55 0 70%,#c9952f 0)',
      'modern' => 'linear-gradient(#c8102e 55%,#f4efe6 55%)',
      'tema' => 'linear-gradient(135deg,' . $content['theme']['bg'] . ' 55%,' . $content['theme']['accent'] . ' 55%)',
  ];
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page narrow">
  @include('admin.partials.alerts')

  <a class="btn small ghost back-link" href="{{ route('admin.edit', $concert) }}">{{ $concert->label() }}</a>
  <h1 class="page-title"><em>{{ __('Booklet') }}</em></h1>

  <form class="card bk-set" method="POST" action="{{ route('admin.booklet.save', $concert) }}" x-data="booklet(@js($booklet))" @submit="$refs.data.value = JSON.stringify(bk)">
    @csrf
    <input type="hidden" name="booklet" x-ref="data">

    <div class="field">
      <span>{{ __('Template') }}</span>
      <div class="bk-tpls">
        @foreach (\App\Support\Booklet::TEMPLATES as $key => $label)
          <label :class="{ on: bk.template === '{{ $key }}' }"><input type="radio" value="{{ $key }}" x-model="bk.template"><i style="background: {{ $swatch[$key] }}"></i><b>{{ __($label) }}</b></label>
        @endforeach
      </div>
    </div>

    <div class="field">
      <span>{{ __('Ukuran') }}</span>
      <div class="bk-seg">
        @foreach (\App\Support\Booklet::SIZES as $key => $label)
          <label :class="{ on: bk.size === '{{ $key }}' }"><input type="radio" value="{{ $key }}" x-model="bk.size">{{ __($label) }}</label>
        @endforeach
      </div>
      <small class="muted" x-show="bk.size === 'a5'">{{ __('Dicetak di kertas A4 bolak-balik lalu dilipat dua.') }}</small>
      <small class="muted" x-show="bk.size === 'a4'" x-cloak>{{ __('Satu halaman satu kertas A4.') }}</small>
      <small class="muted" x-show="bk.size === 'digital'" x-cloak>{{ __('Untuk dibagikan sebagai PDF di HP.') }}</small>
    </div>

    <div class="field">
      <span>{{ __('Bagian dan urutan') }}</span>
      <small class="muted">{{ __('Judul yang dikosongkan ikut judul di halaman event.') }}</small>
    </div>

    <div class="bk-sec">
      <div class="bk-top"><b>{{ __('Cover') }}</b><label class="switch inline"><input type="checkbox" x-model="bk.cover"><span></span></label></div>
    </div>

    <template x-for="(s, i) in bk.sections" :key="s.key">
      <div class="bk-sec" :class="{ off: !s.on }">
        <div class="bk-top">
          <button type="button" class="bk-name" @click="open = open === s.key ? '' : s.key">
            <b x-text="hint[s.key].label"></b>
            <small x-text="s.title || hint[s.key].title"></small>
          </button>
          <button type="button" class="icon" :disabled="i === 0" @click="move(i, -1)" title="{{ __('Naik') }}">&#9650;</button>
          <button type="button" class="icon" :disabled="i === bk.sections.length - 1" @click="move(i, 1)" title="{{ __('Turun') }}">&#9660;</button>
          <label class="switch inline"><input type="checkbox" x-model="s.on"><span></span></label>
        </div>
        <div class="bk-body" x-show="open === s.key" x-cloak>
          <div class="grid">
            <label class="field"><span>{{ __('Label kecil') }}</span><input x-model="s.eyebrow" maxlength="60" :placeholder="hint[s.key].eyebrow"></label>
            <label class="field"><span>{{ __('Judul') }}</span><input x-model="s.title" maxlength="80" :placeholder="hint[s.key].title"></label>
          </div>
          <template x-if="people.includes(s.key)">
            <div class="field">
              <span>{{ __('Tampilan') }}</span>
              <div class="bk-seg">
                <label :class="{ on: s.view === 'photos' }"><input type="radio" value="photos" x-model="s.view">{{ __('Dengan foto') }}</label>
                <label :class="{ on: s.view === 'names' }"><input type="radio" value="names" x-model="s.view">{{ __('Nama saja') }}</label>
              </div>
            </div>
          </template>
          <template x-if="s.key === 'welcome'">
            <div>
              <label class="field"><span>{{ __('Isi sambutan') }}</span><textarea x-model="bk.welcome.text" rows="6" maxlength="3000"></textarea></label>
              <div class="grid">
                <label class="field"><span>{{ __('Nama') }}</span><input x-model="bk.welcome.name" maxlength="80"></label>
                <label class="field"><span>{{ __('Jabatan') }}</span><input x-model="bk.welcome.role" maxlength="80"></label>
              </div>
            </div>
          </template>
        </div>
      </div>
    </template>

    <div class="bk-sec">
      <div class="bk-top">
        <button type="button" class="bk-name" @click="open = open === 'back' ? '' : 'back'"><b>{{ __('Sampul belakang') }}</b></button>
        <label class="switch inline"><input type="checkbox" x-model="bk.back"><span></span></label>
      </div>
      <div class="bk-body" x-show="open === 'back'" x-cloak>
        <label class="field"><span>{{ __('Kalimat penutup') }}</span><input x-model="bk.closing" maxlength="200" placeholder="{{ $content['footer']['greeting'] ?? '' }}"></label>
      </div>
    </div>

    <div class="popup-actions">
      <button class="btn primary" type="submit">{{ __('Simpan') }}</button>
      <button class="btn ghost" type="submit" formaction="{{ route('admin.booklet.preview', $concert) }}" formtarget="_blank">{{ __('Lihat dan unduh PDF') }}</button>
    </div>
  </form>
</main>
<script>
  function booklet(data) {
    return {
      bk: data,
      open: '',
      hint: @js($hint),
      people: @js(\App\Support\Booklet::PEOPLE),
      move(i, d) {
        const list = this.bk.sections;
        const j = i + d;
        if (j < 0 || j >= list.length) return;
        list.splice(j, 0, list.splice(i, 1)[0]);
      },
    };
  }
</script>
@endsection
