@extends('admin.layout')
@section('title', $concert->label())

@php
  $tabs = [
    'acara' => 'Info acara', 'tampilan' => 'Tema & warna', 'hero' => 'Video & poster', 'urutan' => 'Urutan section',
    'tertib' => 'Tata tertib', 'program' => 'Program', 'tentang' => 'Tentang karya', 'lagu' => 'Lagu & makna',
    'komposer' => 'Komposer', 'choir' => 'Profil choir', 'konduktor' => 'Konduktor', 'solois' => 'Solois',
    'anggota' => 'Anggota choir', 'pengiring' => 'Pengiring', 'official' => 'Official', 'footer' => 'Footer & sponsor', 'riwayat' => 'Riwayat',
  ];
  $tabs = array_map(fn ($l) => __($l), $tabs);
  $glyphs = [];
  foreach (array_keys($ornaments) as $k) {
    $glyphs[$k] = view('partials.ornament', ['key' => $k, 'place' => 'glyph'])->render();
  }
  $glyphs['star'] = $glyphs['none'];
  $icons = \App\Support\ConcertDefaults::ICONS;
  $boot = [
    'data' => $data,
    'name' => $concert->label(),
    'live' => $concert->is_live,
    'unpublished' => $unpublished,
    'presets' => $presets,
    'customThemes' => $customThemes,
    'glyphs' => $glyphs,
    'fonts' => $fonts,
    'zone' => \App\Support\ConcertDefaults::ZONES[config('app.timezone')] ?? '',
    'sizes' => \App\Support\RichText::SIZES,
    'urls' => [
      'save' => route('admin.update', $concert),
      'upload' => route('admin.upload'),
      'preview' => route('admin.preview', $concert),
      'publish' => route('admin.publish', $concert),
      'themeSave' => route('admin.themes.store'),
      'themeDelete' => url('/admin/tema/__ID__/hapus'),
    ],
    'tabs' => array_keys($tabs),
  ];
@endphp

@push('head')
  <script id="admin-boot" type="application/json">@json($boot)</script>
  <link rel="stylesheet" href="{{ asset('assets/admin/lib/cropper-1.6.2.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/lib/quill-2.0.3.snow.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::presetFontsUrl() }}">
  <script src="{{ asset('assets/admin/lib/sortable-1.15.2.min.js') }}"></script>
  <script src="{{ asset('assets/admin/lib/cropper-1.6.2.min.js') }}"></script>
  <script src="{{ asset('assets/admin/lib/quill-2.0.3.min.js') }}"></script>
  <script src="{{ asset('assets/admin/admin.js') }}?v={{ filemtime(public_path('assets/admin/admin.js')) }}"></script>
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@section('body')
<div class="app" x-data="concertAdmin()" x-cloak>

  <header class="top">
    <div class="top-left">
      <a class="back" href="{{ route('admin.events') }}" title="{{ __('Semua event') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ __('Event') }}</span>
      </a>
      <strong class="ev-name" x-text="name"></strong>
      <span class="badge" :class="live && 'live'" x-text="live ? t('Tayang') : t('Draft')"></span>
    </div>
    <div class="top-actions">
      <a class="btn small ghost" href="{{ route('admin.tickets', $concert) }}">{{ __('Tiket') }}</a>
      <a class="btn small ghost" href="{{ route('admin.invitations', $concert) }}">{{ __('Undangan') }}</a>
      <a class="btn small ghost" href="{{ route('admin.booklet', $concert) }}">{{ __('Booklet') }}</a>
      <a class="btn small ghost hide-sm" href="{{ route('home') }}" target="_blank" rel="noopener">{{ __('Lihat website') }}</a>
      @include('partials.lang-switch')
      <form class="hide-sm" method="POST" action="{{ route('logout') }}">@csrf<button class="btn small ghost" type="submit">{{ __('Keluar') }}</button></form>
    </div>
  </header>

  <nav class="tabs" aria-label="{{ __('Bagian yang diedit') }}">
    @foreach ($tabs as $id => $label)
      <button type="button" :class="tab === '{{ $id }}' && 'on'" @click="tab = '{{ $id }}'">{{ $label }}</button>
    @endforeach
  </nav>

  <main class="panel">
    @if (session('status'))
      <p class="alert ok">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
      <p class="alert error">{{ $errors->first() }}</p>
    @endif

    <section x-show="tab === 'acara'">
      <h2>{!! __('Info <em>acara</em>') !!}</h2>
      <label class="field"><span>{{ __('Nama event') }} <i class="opt">{{ __('(hanya di admin)') }}</i></span><input x-model="name" maxlength="120"></label>
      <div class="grid">
        <label class="field"><span>{{ __('Nama di header') }}</span><input x-model="data.meta.brandName"></label>
        <label class="field"><span>{{ __('Teks di atas judul') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.meta.presenter" placeholder="{{ __('mis. Sanggar Harmoni mempersembahkan') }}"></label>
        <label class="field"><span>{{ __('Judul') }}</span><input x-model="data.meta.title" placeholder="{{ __('mis. Malam Kudus,') }}"></label>
        <label class="field"><span>{{ __('Kata penekanan') }} <i class="opt">{{ __('(miring berwarna)') }}</i></span><input x-model="data.meta.titleAccent" placeholder="{{ __('mis. Gloria') }}"></label>
        <label class="field full"><span>{{ __('Subjudul') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.meta.subtitle"></label>
        <label class="field"><span>{{ __('Tanggal & jam mulai') }}</span><input type="datetime-local" x-model="data.meta.startAt"></label>
        <label class="field"><span>{{ __('Open gate') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.meta.doorsOpen"></label>
        <label class="field"><span>{{ __('Teks tanggal') }} <i class="opt">{{ __('(kosongkan agar otomatis)') }}</i></span><input x-model="data.meta.date" :placeholder="autoDate() || {{ Js::from(__('mis. Sabtu, 19 Desember 2026')) }}"></label>
        <label class="field"><span>{{ __('Teks jam') }} <i class="opt">{{ __('(kosongkan agar otomatis)') }}</i></span><input x-model="data.meta.time" :placeholder="autoTime() || {{ Js::from(__('mis. 19.00 WIB')) }}"></label>
        <label class="field"><span>{{ __('Durasi (menit)') }}</span><input type="number" min="10" max="600" x-model.number="data.meta.durationMinutes"></label>
        <label class="field"><span>{{ __('Venue') }}</span><input x-model="data.meta.venue"></label>
        <label class="field"><span>{{ __('Alamat') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.meta.venueAddress"></label>
        <label class="field"><span>{{ __('Link Google Maps') }} <i class="opt">{{ __('(opsional)') }}</i></span><input type="url" x-model="data.meta.mapsUrl" placeholder="https://maps.app.goo.gl/..."></label>
      </div>

      <h3>{{ __('Logo') }} <i class="opt">{{ __('(menggantikan nama di header)') }}</i></h3>
      @include('admin.partials.image', ['obj' => 'data.meta', 'field' => 'logo', 'label' => 'logo', 'shape' => 'logo', 'max' => 600, 'ratios' => ['free']])
    </section>

    <section x-show="tab === 'tampilan'">
      <h2>{!! __('Tema & <em>warna</em>') !!}</h2>

      <h3>{{ __('Tema bawaan') }}</h3>
      @foreach (\App\Support\ConcertDefaults::presetGroups() as $group => $ids)
        <p class="preset-group">{{ __($group) }}</p>
        <div class="mgrid">
          @foreach ($ids as $id)
            @php $p = \App\Support\ConcertDefaults::THEME_PRESETS[$id]; @endphp
            <button type="button" class="mcard" :class="data.theme.preset === @js($id) && 'on'" :aria-pressed="data.theme.preset === @js($id)" @click="applyPreset(presets[@js($id)], @js($id))">
              @include('admin.partials.mini-theme', ['t' => $p, 'title' => __('Judul'), 'accent' => __('Aksen'), 'label' => __($p['label'])])
            </button>
          @endforeach
        </div>
      @endforeach

      <h3>{{ __('Tema saya') }}</h3>
      <div class="presets">
        <template x-for="p in customThemes" :key="p.id">
          <div class="preset" :class="data.theme.preset === p.id && 'on'" role="button" tabindex="0" @click="applyPreset(p, p.id)" @keydown.enter="applyPreset(p, p.id)">
            <span class="swatch" :style="`background:${p.bg};color:${p.accent}`"><b :style="`color:${p.ink};font-family:'${p.headingFont}'`">Aa</b><span class="sw-glyph" x-html="p.ornament === 'custom' ? '' : (glyphs[p.ornament] || '')"></span></span>
            <span class="preset-foot"><span x-text="p.label"></span><button type="button" class="icon danger" title="{{ __('Hapus tema') }}" @click.stop="deleteTheme(p)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></button></span>
          </div>
        </template>
        <button type="button" class="preset add-theme" @click="saveTheme()">{{ __('+ Simpan tampilan ini') }}</button>
      </div>

      <div class="theme-preview" :style="`background:${data.theme.bg};color:${data.theme.ink}`">
        <span class="tp-glyph" :style="`color:${data.theme.accent}`" x-html="data.theme.ornament === 'custom' ? (data.theme.ornamentImage ? `<img src='${data.theme.ornamentImage}' alt=''>` : '') : (glyphs[data.theme.ornament] || '')"></span>
        <p :style="`font-family:'${data.theme.bodyFont}';color:${data.theme.accent};font-style:italic`">{{ __('Label kecil') }}</p>
        <p class="tp-title" :style="`font-family:'${data.theme.headingFont}'`">{{ __('Judul') }} <span :style="`font-family:'${data.theme.accentFont}';color:${data.theme.accent};font-style:italic`">{{ __('Penekanan') }}</span></p>
        <p :style="`font-family:'${data.theme.bodyFont}';font-size:18px`">{{ __('Contoh teks isi.') }}</p>
        <span class="tp-btn" :style="`background:${data.theme.accent};color:${isLight(data.theme.accent) ? '#14110a' : '#fff'}`">{{ __('Tombol') }}</span>
        <div class="tp-card" :style="`background:${data.theme.card};border-color:${data.theme.ink}22`">{{ __('Kartu') }}</div>
      </div>

      <h3>{{ __('Ornamen') }}</h3>
      <div class="orn-pick">
        @foreach ($ornaments as $key => $label)
          <label :class="data.theme.ornament === '{{ $key }}' && 'on'">
            <input type="radio" value="{{ $key }}" x-model="data.theme.ornament" @change="markCustom()">
            <span class="op-glyph" :style="`color:${data.theme.accent}`">@if ($key === 'none')<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M6.5 17.5l11-11" stroke="currentColor" stroke-width="1.4"/></svg>@elseif ($key === 'custom')<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="9" cy="10" r="1.6" fill="currentColor"/><path d="M5 17l5-5 4 4 2-2 3 3" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>@else{!! $glyphs[$key] !!}@endif</span>
            <span>{{ __($label) }}</span>
          </label>
        @endforeach
      </div>
      <div x-show="data.theme.ornament === 'custom'" class="box">
        @include('admin.partials.image', ['obj' => 'data.theme', 'field' => 'ornamentImage', 'label' => 'gambar', 'shape' => 'square', 'max' => 900, 'png' => true, 'ratios' => ['free', '1']])
        <p class="hint">{{ __('PNG transparan. Tampil di pojok kanan atas dan di footer.') }}</p>
      </div>
      <label class="field range" x-show="data.theme.ornament !== 'none'">
        <span>{{ __('Kekuatan') }} <b x-text="`${data.theme.ornamentStrength}%`"></b></span>
        <input type="range" min="0" max="100" step="5" x-model.number="data.theme.ornamentStrength" @input="markCustom()">
      </label>

      <h3>{{ __('Ikon tab') }}</h3>
      <div class="icon-row" x-show="!data.meta.favicon">
        <span class="icon-prev" :style="`background:${iconBg()};color:${iconFg()};border-color:${iconFg()}73`" x-html="glyphs[iconGlyph()] || ''"></span>
        <div class="orn-pick icon-pick">
          @foreach ($icons as $key => $label)
            <label :class="data.theme.icon === '{{ $key }}' && 'on'">
              <input type="radio" value="{{ $key }}" x-model="data.theme.icon" @change="markCustom()">
              <span class="op-glyph" :style="`color:${data.theme.accent}`">@if ($key === 'auto')<svg viewBox="0 0 24 24"><path d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3M18 3v4h-4M6 21v-4h4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>@else{!! $glyphs[$key === 'star' ? 'none' : $key] !!}@endif</span>
              <span>{{ __($label) }}</span>
            </label>
          @endforeach
        </div>
      </div>
      <div x-show="!data.meta.favicon">
        <label class="switch"><input type="checkbox" x-model="data.theme.iconOwnColor" @change="if ($event.target.checked) { data.theme.iconBg = data.theme.bg; data.theme.iconColor = data.theme.accent } markCustom()"><span></span> {{ __('Warna ikon sendiri') }}</label>
        <div class="grid colors" x-show="data.theme.iconOwnColor">
          @foreach (['iconBg' => 'Latar ikon', 'iconColor' => 'Warna ikon'] as $k => $label)
            <label class="field color">
              <span>{{ __($label) }}</span>
              <div><input type="color" x-model="data.theme.{{ $k }}" @input="markCustom()"><input x-model="data.theme.{{ $k }}" @input="markCustom()" maxlength="7" :class="!isHex(data.theme.{{ $k }}) && 'bad'"></div>
            </label>
          @endforeach
        </div>
      </div>
      <div class="box">
        <p class="hint" style="margin-top:0">{{ __('Atau pakai gambar sendiri (persegi, min. 192 px).') }}</p>
        @include('admin.partials.image', ['obj' => 'data.meta', 'field' => 'favicon', 'label' => 'ikon', 'shape' => 'square', 'max' => 512, 'ratios' => ['1']])
      </div>

      <h3>{{ __('Warna') }}</h3>
      <div class="grid colors">
        @foreach (['bg' => 'Latar utama', 'bgSoft' => 'Latar selang-seling', 'card' => 'Latar kartu', 'ink' => 'Teks', 'accent' => 'Aksen'] as $k => $label)
          <label class="field color">
            <span>{{ __($label) }}</span>
            <div><input type="color" x-model="data.theme.{{ $k }}" @input="markCustom()"><input x-model="data.theme.{{ $k }}" @input="markCustom()" maxlength="7" :class="!isHex(data.theme.{{ $k }}) && 'bad'"></div>
          </label>
        @endforeach
      </div>

      <h3>{{ __('Font') }}</h3>
      <div class="grid">
        @foreach (['headingFont' => 'Judul & tombol', 'bodyFont' => 'Teks isi', 'accentFont' => 'Kata penekanan'] as $k => $label)
          <label class="field">
            <span>{{ __($label) }}</span>
            <select x-model="data.theme.{{ $k }}" @change="markCustom(); loadFont(data.theme.{{ $k }})">
              <template x-for="f in fonts" :key="f"><option :value="f" x-text="f" :selected="f === data.theme.{{ $k }}"></option></template>
            </select>
          </label>
        @endforeach
      </div>

      <h3>{{ __('Efek') }}</h3>
      <label class="switch"><input type="checkbox" x-model="data.theme.sparkles" @change="markCustom()"><span></span> {{ __('Kilau melayang') }}</label>
      <label class="switch"><input type="checkbox" x-model="data.theme.grain" @change="markCustom()"><span></span> {{ __('Tekstur butiran') }}</label>
    </section>

    <section x-show="tab === 'hero'">
      <h2>{!! __('Video & <em>poster</em>') !!}</h2>

      <div class="radio-row">
        <label><input type="radio" value="none" x-model="data.hero.videoType"> {{ __('Tanpa video') }}</label>
        <label><input type="radio" value="mp4" x-model="data.hero.videoType"> {{ __('Upload MP4') }}</label>
        <label><input type="radio" value="youtube" x-model="data.hero.videoType"> {{ __('Link YouTube') }}</label>
      </div>

      <div x-show="data.hero.videoType === 'mp4'" class="box">
        <p class="hint">{{ __('Maks. 8 MB biar ringan di HP.') }}</p>
        <video x-show="data.hero.video" :src="data.hero.video" class="video-prev" muted loop playsinline controls></video>
        <div class="img-actions">
          <label class="btn small">
            <span x-text="busy(data.hero, 'video') ? t('Mengupload :n%', { n: pct(data.hero, 'video') }) : (data.hero.video ? t('Ganti video') : t('Upload video MP4'))"></span>
            <input type="file" accept="video/mp4" hidden @change="upload($event, data.hero, 'video', 'video')">
          </label>
          <button type="button" class="btn small ghost" x-show="data.hero.video" @click="data.hero.video = ''">{{ __('Hapus') }}</button>
        </div>
      </div>

      <div x-show="data.hero.videoType === 'youtube'" class="box">
        <label class="field full"><span>{{ __('Link YouTube') }}</span><input x-model="data.hero.youtubeUrl" placeholder="https://www.youtube.com/watch?v=..."></label>
        <p class="hint" x-show="data.hero.youtubeUrl && !ytId(data.hero.youtubeUrl)" style="color:var(--danger)">{{ __('Link belum dikenali. Salin link dari tombol Share di YouTube.') }}</p>
        <img x-show="ytId(data.hero.youtubeUrl)" :src="`https://i.ytimg.com/vi/${ytId(data.hero.youtubeUrl)}/hqdefault.jpg`" class="yt-thumb" alt="">
      </div>

      <h3>{{ __('Yang tampil di hero') }}</h3>
      <label class="switch"><input type="checkbox" x-model="data.hero.showFacts"><span></span> {{ __('Tanggal, jam, venue') }}</label>
      <label class="switch"><input type="checkbox" x-model="data.hero.showCountdown"><span></span> {{ __('Hitung mundur') }} <i class="opt">{{ __('(butuh Waktu mulai)') }}</i></label>
      <label class="switch"><input type="checkbox" x-model="data.hero.showButtons"><span></span> {{ __('Tombol program & lirik') }}</label>

      <h3>{{ __('Poster') }}</h3>
      @include('admin.partials.image', ['obj' => 'data.hero', 'field' => 'poster', 'label' => 'poster', 'shape' => 'wide', 'max' => 1920, 'ratios' => ['16/9', '4/5', 'free']])
    </section>

    <section x-show="tab === 'urutan'">
      <h2>{!! __('Urutan & <em>tampilan</em>') !!}</h2>

      <div class="fixed-row"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 018 0v3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>{{ __('Hero') }}</div>
      <div class="sort-list" x-sortable="data.sections">
        <template x-for="(s, i) in data.sections" :key="s._k">
          <div class="sec-row sort-item" :class="!s.visible && 'off'">
            <div class="sec-row-head">
              @include('admin.partials.drag')
              <span class="sec-num" x-text="i + 1"></span>
              <strong x-text="sectionName(s.key)"></strong>
              <label class="switch inline"><input type="checkbox" x-model="s.visible"><span></span><em x-text="s.visible ? t('Tampil') : t('Disembunyikan')"></em></label>
            </div>
            <div class="grid" x-show="s.visible">
              <label class="field"><span>{{ __('Nama di navigasi kanan') }}</span><input x-model="s.navLabel"></label>
              <label class="field"><span>{{ __('Label kecil di atas judul') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="s.eyebrow" :placeholder="autoEyebrow(s.key) ? t('(otomatis)') : ''"></label>
              <template x-if="!nameTitled(s.key)">
                <label class="field"><span>{{ __('Judul') }}</span><input x-model="s.title"></label>
              </template>
              <template x-if="!nameTitled(s.key)">
                <label class="field"><span>{{ __('Kata penekanan') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="s.titleAccent"></label>
              </template>
            </div>
            <div class="opts" x-show="s.visible && optKeys(s).length">
              <template x-for="name in optKeys(s)" :key="name">
                <label class="switch inline small"><input type="checkbox" x-model="s.options[name]"><span></span><em x-text="optionLabel(name)"></em></label>
              </template>
            </div>
          </div>
        </template>
      </div>
      <div class="fixed-row"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 018 0v3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>{{ __('Footer') }}</div>
    </section>

    <section x-show="tab === 'tertib'">
      <h2>{!! __('Tata <em>tertib</em>') !!}</h2>
      <p class="empty" x-show="!data.houseRules.length">{{ __('Belum ada aturan.') }}</p>
      <div class="sort-list" x-sortable="data.houseRules">
        <template x-for="(r, i) in data.houseRules" :key="r._k">
          <div class="card sort-item">
            <div class="card-head"><strong x-text="`${i + 1}. ${r.title || t('Aturan baru')}`"></strong>@include('admin.partials.tools', ['list' => 'data.houseRules', 'i' => 'i', 'what' => 'aturan ini'])</div>
            <label class="field"><span>{{ __('Judul') }}</span><input x-model="r.title"></label>
            <div class="field"><span>{{ __('Penjelasan') }} <i class="opt">{{ __('(opsional)') }}</i></span>@include('admin.partials.rich', ['obj' => 'r', 'field' => 'text', 'size' => 'short'])</div>
          </div>
        </template>
      </div>
      <button type="button" class="btn add" @click="add(data.houseRules, { title: '', text: '' })">{{ __('+ Tambah aturan') }}</button>
    </section>

    <section x-show="tab === 'program'">
      <h2>{!! __('Program <em>konser</em>') !!}</h2>
      <p class="hint">{{ __('Karya yang ditambahkan di sini otomatis muncul di Lagu & makna.') }}</p>
      <datalist id="dl-composers"><template x-for="n in composerNames()" :key="n"><option :value="n"></option></template></datalist>
      <datalist id="dl-performers"><template x-for="n in performerNames()" :key="n"><option :value="n"></option></template></datalist>
      <p class="empty" x-show="!data.program.length">{{ __('Belum ada sesi.') }}</p>
      <div class="sort-list" x-sortable="data.program">
        <template x-for="(b, bi) in data.program" :key="b._k">
          <div class="card sort-item" :class="b.type === 'intermission' && 'card-break'">
            <div class="card-head">
              <strong x-text="b.type === 'intermission' ? (b.title || t('Istirahat')) : t('Sesi: :title', { title: b.title || t('(tanpa judul)') })"></strong>
              @include('admin.partials.tools', ['list' => 'data.program', 'i' => 'bi', 'what' => 'blok ini'])
            </div>
            <div class="grid">
              <label class="field"><span x-text="b.type === 'intermission' ? t('Teks istirahat') : t('Judul sesi')"></span><input x-model="b.title"></label>
              <label class="field"><span x-text="b.type === 'intermission' ? t('Durasi (opsional)') : t('Jam mulai (opsional)')"></span><input x-model="b.time" :disabled="!b.showTime" :placeholder="b.type === 'intermission' ? t('mis. 15 menit') : t('mis. 19.00 WIB')"></label>
            </div>
            <label class="switch small"><input type="checkbox" x-model="b.showTime"><span></span><em x-text="b.type === 'intermission' ? t('Tampilkan durasi istirahat') : t('Tampilkan jam mulai')"></em></label>
            <template x-if="b.type === 'session'">
              <div class="sub-list" x-sortable="b.items">
                <template x-for="(it, ii) in b.items" :key="it._k">
                  <div class="sub-item sort-item">
                    <div class="grid four">
                      <label class="field"><span>{{ __('No.') }}</span><input x-model="it.no"></label>
                      <label class="field"><span>{{ __('Judul karya') }}</span><input x-model="it.title"></label>
                      <label class="field"><span>{{ __('Komposer') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="it.composer" list="dl-composers"></label>
                      <label class="field"><span>{{ __('Pengisi') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="it.performer" list="dl-performers"></label>
                    </div>
                    @include('admin.partials.tools', ['list' => 'b.items', 'i' => 'ii', 'what' => 'karya ini'])
                  </div>
                </template>
                <button type="button" class="btn small add" @click="add(b.items, newProgramItem(b))">{{ __('+ Tambah karya') }}</button>
              </div>
            </template>
          </div>
        </template>
      </div>
      <div class="add-row">
        <button type="button" class="btn add" @click="add(data.program, { type: 'session', title: '', time: '', showTime: true, items: [] })">{{ __('+ Tambah sesi') }}</button>
        <button type="button" class="btn add" @click="add(data.program, { type: 'intermission', title: 'Istirahat', time: '', showTime: true, items: [] })">{{ __('+ Tambah istirahat') }}</button>
      </div>
    </section>

    <section x-show="tab === 'tentang'">
      <h2>{!! __('Tentang <em>karya</em>') !!}</h2>
      <div class="field"><span>{{ __('Isi') }}</span>@include('admin.partials.rich', ['obj' => 'data.about', 'field' => 'body', 'size' => 'tall'])</div>
    </section>

    <section x-show="tab === 'lagu'">
      <h2>{!! __('Lagu & <em>makna</em>') !!}</h2>
      <p class="hint">{{ __('Nomor, judul, dan sesi diambil dari Program. Di sini cukup isi lirik dan maknanya.') }} <button type="button" class="link-btn" @click="tab = 'program'">{{ __('Ubah di Program') }}</button></p>
      <p class="empty" x-show="!songCount().all">{{ __('Belum ada karya di Program.') }}</p>
      <template x-for="b in data.program" :key="b._k">
        <div class="card" x-show="b.type === 'session' && b.items.length">
          <div class="card-head">
            <strong x-text="b.title || t('(tanpa judul)')"></strong>
            <small class="muted" x-text="t(':n dari :m tampil', { n: b.items.filter((i) => i.song.show).length, m: b.items.length })"></small>
          </div>
          <div class="sub-list">
            <template x-for="it in b.items" :key="it._k">
              <details class="sub-item song-edit" :class="!it.song.show && 'is-off'">
                <summary>
                  <span class="t" x-text="`${it.no ? it.no + '. ' : ''}${it.title || t('(tanpa judul)')}`"></span>
                  <small x-text="it.song.show ? [it.song.type, it.song.voice].filter(Boolean).join(', ') : t('Disembunyikan')"></small>
                </summary>
                <div class="song-body-edit">
                  <label class="switch small"><input type="checkbox" x-model="it.song.show"><span></span><em>{{ __('Tampilkan di Lagu & makna') }}</em></label>
                  <div class="grid">
                    <label class="field"><span>{{ __('Jenis') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="it.song.type" placeholder="{{ __('mis. Chorus, Solo, Duet') }}"></label>
                    <label class="field"><span>{{ __('Suara / penyanyi') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="it.song.voice" placeholder="{{ __('mis. SATB, Sopran') }}"></label>
                  </div>
                  <div class="grid">
                    <label class="field"><span>{{ __('Lirik') }} <i class="opt">{{ __('(opsional)') }}</i></span><textarea rows="8" x-model="it.song.lyrics"></textarea></label>
                    <label class="field"><span>{{ __('Terjemahan') }} <i class="opt">{{ __('(opsional)') }}</i></span><textarea rows="8" x-model="it.song.translation"></textarea></label>
                  </div>
                  <label class="field"><span>{{ __('Sumber / keterangan') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="it.song.scripture" placeholder="{{ __('mis. Lukas 2:14, Lagu daerah Jawa Tengah, Ciptaan Opick') }}"></label>
                  <div class="field"><span>{{ __('Catatan makna') }} <i class="opt">{{ __('(opsional)') }}</i></span>@include('admin.partials.rich', ['obj' => 'it.song', 'field' => 'notes', 'size' => 'short'])</div>
                </div>
              </details>
            </template>
          </div>
        </div>
      </template>
    </section>

    @foreach ([
      'komposer' => ['list' => 'data.composers', 'title' => 'Komposer', 'role' => null, 'years' => true],
      'konduktor' => ['list' => 'data.conductors', 'title' => 'Konduktor', 'role' => 'Peran (mis. Konduktor)', 'years' => false],
      'solois' => ['list' => 'data.soloists', 'title' => 'Solois', 'role' => 'Suara (mis. Sopran)', 'years' => false],
    ] as $tabId => $cfg)
      <section x-show="tab === '{{ $tabId }}'">
        <h2><em>{{ __($cfg['title']) }}</em></h2>
        <p class="empty" x-show="!{{ $cfg['list'] }}.length">{{ __('Belum ada data.') }}</p>
        <div class="sort-list" x-sortable="{{ $cfg['list'] }}">
          <template x-for="(p, i) in {{ $cfg['list'] }}" :key="p._k">
            <div class="card sort-item">
              <div class="card-head"><strong x-text="p.name || t('Nama belum diisi')"></strong>@include('admin.partials.tools', ['list' => $cfg['list'], 'i' => 'i', 'what' => 'orang ini'])</div>
              <div class="person-grid">
                @include('admin.partials.image', ['obj' => 'p', 'field' => 'photo', 'label' => 'foto', 'shape' => 'portrait', 'max' => 1000, 'ratios' => ['4/5']])
                <div>
                  <label class="field"><span>{{ __('Nama') }}</span><input x-model="p.name" @focus="nameWas = p.name" @change="renamed(nameWas, p.name)"></label>
                  @if ($cfg['role'])<label class="field"><span>{{ __($cfg['role']) }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="p.role"></label>@endif
                  @if ($cfg['years'])<label class="field"><span>{{ __('Tahun hidup') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="p.years" placeholder="{{ __('mis. 1685 – 1759') }}"></label>@endif
                  <div class="field"><span>{{ __('Keterangan') }} <i class="opt">{{ __('(opsional)') }}</i></span>
                    <div class="notes">
                      <template x-for="(n, ni) in (p.notes || [])" :key="ni">
                        <div class="note-row">
                          <input x-model="p.notes[ni]" maxlength="120" placeholder="{{ __('mis. Paroki Santo Yusup') }}">
                          <button type="button" class="icon danger" title="{{ __('Hapus keterangan') }}" @click="p.notes.splice(ni, 1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>
                        </div>
                      </template>
                      <button type="button" class="add-note" x-show="(p.notes || []).length < 5" @click="(p.notes ||= []).push('')">{{ __('+ Tambah keterangan') }}</button>
                    </div>
                  </div>
                  <div class="field"><span>{{ __('Bio') }} <i class="opt">{{ __('(opsional)') }}</i></span>@include('admin.partials.rich', ['obj' => 'p', 'field' => 'bio'])</div>
                </div>
              </div>
            </div>
          </template>
        </div>
        <button type="button" class="btn add" @click="add({{ $cfg['list'] }}, { name: '', role: '', years: '', photo: '', bio: '', notes: [] })">{{ __('+ Tambah :item', ['item' => strtolower(__($cfg['title']))]) }}</button>
      </section>
    @endforeach

    <section x-show="tab === 'choir'">
      <h2>{!! __('Profil <em>choir</em>') !!}</h2>
      <div class="person-grid">
        @include('admin.partials.image', ['obj' => 'data.choir', 'field' => 'photo', 'label' => 'foto', 'shape' => 'wide', 'max' => 1800, 'ratios' => ['16/10']])
        <div>
          <label class="field"><span>{{ __('Nama') }}</span><input x-model="data.choir.name" @focus="nameWas = data.choir.name" @change="renamed(nameWas, data.choir.name)"></label>
          <div class="field"><span>{{ __('Profil') }}</span>@include('admin.partials.rich', ['obj' => 'data.choir', 'field' => 'bio', 'size' => 'tall'])</div>
        </div>
      </div>
    </section>

    @foreach ([
      'anggota' => ['data.members', 'Anggota choir', 'Nama suara (mis. Sopran)', 'pemimpin suara', 'anggota'],
      'pengiring' => ['data.accompanists', 'Pengiring', 'Instrumen (mis. Violin I)', 'leader / concert master', 'pemusik'],
      'official' => ['data.officials', 'Official', 'Nama kelompok (boleh kosong)', 'ketua', 'orang'],
    ] as $tabId => [$list, $title, $groupLabel, $starLabel, $person])
      <section x-show="tab === '{{ $tabId }}'">
        <h2><em>{{ __($title) }}</em></h2>
        <p class="hint">★ = {{ __($starLabel) }}</p>
        <p class="empty" x-show="!{{ $list }}.length">{{ __('Belum ada kelompok.') }}</p>
        <div class="sort-list" x-sortable="{{ $list }}">
          <template x-for="(g, gi) in {{ $list }}" :key="g._k">
            <div class="card sort-item">
              <div class="card-head">
                <strong x-text="`${g.group || t('Kelompok baru')} (${t(':n orang', { n: g.people.length })})`"></strong>
                @include('admin.partials.tools', ['list' => $list, 'i' => 'gi', 'what' => 'kelompok ini beserta semua orangnya'])
              </div>
              <label class="field"><span>{{ __($groupLabel) }}</span><input x-model="g.group"></label>

              <div class="member-grid" x-sortable="g.people">
                <template x-for="(p, pi) in g.people" :key="p._k">
                  <div class="member sort-item" :class="p.leader && 'lead'">
                    @include('admin.partials.drag')
                    <label class="m-thumb" :style="p.photo ? `background-image:url('${p.photo}')` : ''" :title="p.photo ? 'Ganti foto' : 'Upload foto'">
                      <span x-show="!p.photo && !busy(p, 'photo')">{{ __('+ Foto') }}</span>
                      <span x-show="busy(p, 'photo')" x-text="`${pct(p, 'photo')}%`"></span>
                      <input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, p, 'photo', 'image', 600, ['4/5'])">
                    </label>
                    <input class="m-name-input" x-model="p.name" placeholder="{{ __('Nama') }}">
                    <div class="notes">
                      <template x-for="(n, ni) in (p.notes || [])" :key="ni">
                        <div class="note-row">
                          <input x-model="p.notes[ni]" maxlength="120" placeholder="{{ __('Keterangan') }}">
                          <button type="button" class="icon danger" title="{{ __('Hapus keterangan') }}" @click="p.notes.splice(ni, 1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>
                        </div>
                      </template>
                      <button type="button" class="add-note" x-show="(p.notes || []).length < 5" @click="(p.notes ||= []).push('')">{{ __('+ Keterangan') }}</button>
                    </div>
                    <div class="m-tools">
                      <label class="m-lead" title="{{ __($starLabel) }}"><input type="checkbox" x-model="p.leader"> ★</label>
                      <button type="button" class="icon" title="{{ __('Hapus foto') }}" x-show="p.photo" @click="p.photo = ''">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 9l8 6M16 9l-8 6" stroke="currentColor" stroke-width="1.6"/></svg>
                      </button>
                      <button type="button" class="icon danger" title="{{ __('Hapus orang ini') }}" @click="remove(g.people, pi, p.name || t('orang ini'))">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                      </button>
                    </div>
                  </div>
                </template>
                <button type="button" class="add-member" @click="add(g.people, { name: '', photo: '', leader: false, notes: [] })">{{ __('+ Tambah :item', ['item' => __($person)]) }}</button>
              </div>

              <details class="bulk">
                <summary>{{ __('Tambah banyak nama sekaligus') }}</summary>
                <p class="hint">{{ __('Satu nama per baris, akhiri dengan * untuk :label.', ['label' => __($starLabel)]) }}</p>
                <textarea rows="5" x-model="g._bulk" placeholder="{{ __('Nama Pertama') }} *&#10;{{ __('Nama Kedua') }}"></textarea>
                <button type="button" class="btn small" @click="bulkAdd(g)">{{ __('Tambahkan') }}</button>
              </details>
            </div>
          </template>
        </div>
        <button type="button" class="btn add" @click="add({{ $list }}, { group: '', people: [] })">{{ __('+ Tambah kelompok') }}</button>
      </section>
    @endforeach

    <section x-show="tab === 'footer'">
      <h2>{!! __('Footer & <em>sponsor</em>') !!}</h2>
      <div class="grid">
        <label class="field"><span>{{ __('Ucapan penutup') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.footer.greeting" placeholder="{{ __('mis. Selamat Natal 2026') }}"></label>
        <label class="field"><span>{{ __('Teks hak cipta') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="data.footer.copyright" placeholder="{{ __('mis. © 2026 Sanggar Harmoni') }}"></label>
      </div>

      <h3>{{ __('Yang tampil di footer') }}</h3>
      <div class="opts">
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showGreeting"><span></span><em>{{ __('Ucapan penutup') }}</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showSocials"><span></span><em>{{ __('Ikon media sosial') }}</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showContacts"><span></span><em>{{ __('Kontak') }}</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showSponsors"><span></span><em>{{ __('Sponsor') }}</em></label>
      </div>

      <h3>{{ __('Sponsor') }}</h3>
      <div class="sort-list" x-sortable="data.footer.sponsors">
        <template x-for="(s, i) in data.footer.sponsors" :key="s._k">
          <div class="card sort-item" :class="!s.visible && 'off'">
            <div class="card-head">
              <label class="switch inline"><input type="checkbox" x-model="s.visible"><span></span><strong x-text="s.name || t('Sponsor baru')"></strong></label>
              @include('admin.partials.tools', ['list' => 'data.footer.sponsors', 'i' => 'i', 'what' => 'sponsor ini'])
            </div>
            <div class="person-grid">
              @include('admin.partials.image', ['obj' => 's', 'field' => 'logo', 'label' => 'logo', 'shape' => 'logo', 'max' => 800, 'ratios' => ['free']])
              <div>
                <label class="field"><span>{{ __('Nama sponsor') }}</span><input x-model="s.name"></label>
                <label class="field"><span>{{ __('Link') }} <i class="opt">{{ __('(opsional)') }}</i></span><input type="url" x-model="s.url" placeholder="https://"></label>
              </div>
            </div>
          </div>
        </template>
      </div>
      <button type="button" class="btn add" @click="add(data.footer.sponsors, { name: '', logo: '', url: '', visible: true })">{{ __('+ Tambah sponsor') }}</button>

      <h3>{{ __('Kontak') }}</h3>
      <div class="sort-list" x-sortable="data.footer.contacts">
        <template x-for="(c, i) in data.footer.contacts" :key="c._k">
          <div class="sub-item sort-item">
            <div class="grid three">
              <label class="field"><span>{{ __('Label') }}</span><input x-model="c.label" placeholder="{{ __('mis. WhatsApp') }}"></label>
              <label class="field"><span>{{ __('Teks') }}</span><input x-model="c.value" placeholder="{{ __('mis. 0812-xxxx-xxxx') }}"></label>
              <label class="field"><span>{{ __('Link') }} <i class="opt">{{ __('(opsional)') }}</i></span><input x-model="c.url" placeholder="https://wa.me/62812… atau mailto:…"></label>
            </div>
            @include('admin.partials.tools', ['list' => 'data.footer.contacts', 'i' => 'i', 'what' => 'kontak ini'])
          </div>
        </template>
      </div>
      <button type="button" class="btn small add" @click="add(data.footer.contacts, { label: '', value: '', url: '' })">{{ __('+ Tambah kontak') }}</button>

      <h3>{{ __('Media sosial') }} <i class="opt">{{ __('(ikon bulat)') }}</i></h3>
      <div class="sort-list" x-sortable="data.footer.socials">
        <template x-for="(s, i) in data.footer.socials" :key="s._k">
          <div class="sub-item sort-item">
            <div class="grid">
              <label class="field"><span>{{ __('Nama') }}</span>
                <select x-model="s.name">
                  <template x-for="n in ['Instagram','YouTube','TikTok','Facebook','WhatsApp','Website']" :key="n"><option :value="n" x-text="n" :selected="n === s.name"></option></template>
                </select>
              </label>
              <label class="field"><span>{{ __('Link') }}</span><input type="url" x-model="s.url" placeholder="https://instagram.com/..."></label>
            </div>
            @include('admin.partials.tools', ['list' => 'data.footer.socials', 'i' => 'i', 'what' => 'media sosial ini'])
          </div>
        </template>
      </div>
      <button type="button" class="btn small add" @click="add(data.footer.socials, { name: 'Instagram', url: '' })">{{ __('+ Tambah media sosial') }}</button>
    </section>

    <section x-show="tab === 'riwayat'">
      <h2>{!! __('Riwayat <em>simpan</em>') !!}</h2>
      <p class="hint">{{ __('30 simpanan terakhir. Memulihkan mengembalikan isi ke draft.') }}</p>
      @if ($revisions->isEmpty())
        <p class="empty">{{ __('Belum ada riwayat.') }}</p>
      @else
        <ul class="revisions">
          @foreach ($revisions as $rev)
            <li>
              <span><strong>{{ $rev->created_at->timezone(config('app.timezone'))->format('d M Y, H.i') }}</strong> <small class="muted">{{ $rev->note }}</small></span>
              <form method="POST" action="{{ route('admin.restore', [$concert, $rev]) }}" @submit="confirmSubmit($event, 'Pulihkan versi ini ke draft?')">
                @csrf
                <button class="btn small ghost" type="submit">{{ __('Pulihkan') }}</button>
              </form>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </main>

  <footer class="savebar">
    <p class="save-status" :class="statusClass()" x-text="statusText()"></p>
    <div class="save-actions">
      <button type="button" class="btn ghost" @click="preview()">{{ __('Pratinjau') }}</button>
      <button type="button" class="btn" @click="save()" :disabled="saving" x-text="saving ? t('Menyimpan…') : t('Simpan')"></button>
      <button type="button" class="btn primary" @click="publish()" :disabled="publishing || saving || (live && !unpublished && !dirty)" x-text="publishing ? t('Menayangkan…') : t('Tayangkan')"></button>
    </div>
  </footer>

  <template id="rte-toolbar">
    <div class="rte-bar">
      <span class="ql-formats">
        <select class="ql-size" title="{{ __('Ukuran huruf') }}">
          <option selected>{{ __('Normal') }}</option>
          @foreach (\App\Support\RichText::SIZES as $px)<option value="{{ $px }}px">{{ $px }}</option>@endforeach
        </select>
      </span>
      <span class="ql-formats">
        <button type="button" class="ql-bold" title="{{ __('Tebal') }} (Ctrl+B)" aria-label="{{ __('Tebal') }}"></button>
        <button type="button" class="ql-italic" title="{{ __('Miring') }} (Ctrl+I)" aria-label="{{ __('Miring') }}"></button>
        <button type="button" class="ql-underline" title="{{ __('Garis bawah') }} (Ctrl+U)" aria-label="{{ __('Garis bawah') }}"></button>
      </span>
      <span class="ql-formats">
        <button type="button" class="ql-align" value="left" title="{{ __('Rata kiri') }}" aria-label="{{ __('Rata kiri') }}"><svg viewBox="0 0 18 18"><line class="ql-stroke" x1="3" x2="15" y1="9" y2="9"/><line class="ql-stroke" x1="3" x2="13" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="9" y1="4" y2="4"/></svg></button>
        <button type="button" class="ql-align" value="center" title="{{ __('Rata tengah') }}" aria-label="{{ __('Rata tengah') }}"></button>
        <button type="button" class="ql-align" value="right" title="{{ __('Rata kanan') }}" aria-label="{{ __('Rata kanan') }}"></button>
        <button type="button" class="ql-align" value="justify" title="{{ __('Rata kiri-kanan') }}" aria-label="{{ __('Rata kiri-kanan') }}"></button>
      </span>
    </div>
  </template>

  <dialog class="dialog crop-dialog" x-ref="cropDialog" @close="cropClosed()">
    <div class="card">
      <h3>{{ __('Atur foto') }}</h3>
      <div class="crop-stage"><img x-ref="cropImg" alt=""></div>
      <div class="crop-tools">
        <label class="crop-zoom"><span>{{ __('Zoom') }}</span><input type="range" min="0" max="100" step="1" x-model.number="crop.zoom" @input="cropZoom()"></label>
        <button type="button" class="btn small ghost" @click="cropRotate()">{{ __('Putar') }}</button>
      </div>
      <div class="crop-ratios" x-show="crop.ratios.length > 1">
        <template x-for="r in crop.ratios" :key="r">
          <button type="button" class="chip" :class="crop.ratio === r && 'on'" @click="setRatio(r)" x-text="ratioLabel(r)"></button>
        </template>
      </div>
      <div class="crop-foot">
        <div class="crop-preview-wrap">
          <span class="muted small">{{ __('Pratinjau') }}</span>
          <div class="crop-preview" x-ref="cropPreview" :style="`aspect-ratio: ${crop.aspect}`"></div>
        </div>
        <p class="hint">{{ __('Geser foto untuk mengatur posisi. Cubit, scroll, atau pakai slider untuk zoom. Foto dikompres otomatis saat disimpan.') }}</p>
      </div>
      <div class="dialog-actions">
        <button type="button" class="btn ghost" @click="cropCancel()">{{ __('Batal') }}</button>
        <button type="button" class="btn primary" @click="cropApply()">{{ __('Pakai foto') }}</button>
      </div>
    </div>
  </dialog>
</div>
@endsection
