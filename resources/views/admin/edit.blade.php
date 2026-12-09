@extends('admin.layout')
@section('title', $concert->label())

@php
  $tabs = [
    'acara' => 'Info acara', 'tampilan' => 'Tema & warna', 'hero' => 'Video & poster', 'urutan' => 'Urutan section',
    'tertib' => 'Tata tertib', 'program' => 'Program', 'tentang' => 'Tentang karya', 'lagu' => 'Lagu & makna',
    'komposer' => 'Komposer', 'choir' => 'Profil choir', 'konduktor' => 'Konduktor', 'solois' => 'Solois',
    'anggota' => 'Anggota choir', 'pengiring' => 'Pengiring', 'footer' => 'Footer & sponsor', 'riwayat' => 'Riwayat',
  ];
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
  <script src="{{ asset('assets/admin/lib/sortable-1.15.2.min.js') }}"></script>
  <script src="{{ asset('assets/admin/admin.js') }}?v={{ filemtime(public_path('assets/admin/admin.js')) }}"></script>
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@section('body')
<div class="app" x-data="concertAdmin()" x-cloak>

  <header class="top">
    <div class="top-left">
      <a class="back" href="{{ route('admin.events') }}" title="Semua event">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Event</span>
      </a>
      <strong class="ev-name" x-text="name"></strong>
      <span class="badge" :class="live && 'live'" x-text="live ? 'Tayang' : 'Draft'"></span>
    </div>
    <div class="top-actions">
      <a class="btn small ghost" href="{{ route('admin.tickets', $concert) }}">Tiket</a>
      <a class="btn small ghost hide-sm" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat website</a>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn small ghost" type="submit">Keluar</button></form>
    </div>
  </header>

  <nav class="tabs" aria-label="Bagian yang diedit">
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
      <h2>Info <em>acara</em></h2>
      <label class="field"><span>Nama event <i class="opt">(hanya di admin)</i></span><input x-model="name" maxlength="120"></label>
      <div class="grid">
        <label class="field"><span>Nama di header</span><input x-model="data.meta.brandName"></label>
        <label class="field"><span>Teks di atas judul <i class="opt">(opsional)</i></span><input x-model="data.meta.presenter" placeholder="mis. Sanggar Harmoni mempersembahkan"></label>
        <label class="field"><span>Judul</span><input x-model="data.meta.title" placeholder="mis. Malam Kudus,"></label>
        <label class="field"><span>Kata penekanan <i class="opt">(miring berwarna)</i></span><input x-model="data.meta.titleAccent" placeholder="mis. Gloria"></label>
        <label class="field full"><span>Subjudul <i class="opt">(opsional)</i></span><input x-model="data.meta.subtitle"></label>
        <label class="field"><span>Tanggal</span><input x-model="data.meta.date" placeholder="mis. Sabtu, 19 Desember 2026"></label>
        <label class="field"><span>Jam</span><input x-model="data.meta.time" placeholder="mis. 19.00 WIB"></label>
        <label class="field"><span>Open gate <i class="opt">(opsional)</i></span><input x-model="data.meta.doorsOpen"></label>
        <label class="field"><span>Waktu mulai <i class="opt">(untuk hitung mundur)</i></span><input type="datetime-local" x-model="data.meta.startAt"></label>
        <label class="field"><span>Durasi (menit)</span><input type="number" min="10" max="600" x-model.number="data.meta.durationMinutes"></label>
        <label class="field"><span>Venue</span><input x-model="data.meta.venue"></label>
        <label class="field"><span>Alamat <i class="opt">(opsional)</i></span><input x-model="data.meta.venueAddress"></label>
        <label class="field"><span>Link Google Maps <i class="opt">(opsional)</i></span><input type="url" x-model="data.meta.mapsUrl" placeholder="https://maps.app.goo.gl/..."></label>
      </div>

      <h3>Logo <i class="opt">(menggantikan nama di header)</i></h3>
      @include('admin.partials.image', ['obj' => 'data.meta', 'field' => 'logo', 'label' => 'logo', 'shape' => 'logo', 'max' => 600])
    </section>

    <section x-show="tab === 'tampilan'">
      <h2>Tema &amp; <em>warna</em></h2>

      <h3>Tema bawaan</h3>
      <div class="presets">
        <template x-for="(p, id) in presets" :key="id">
          <button type="button" class="preset" :class="data.theme.preset === id && 'on'" @click="applyPreset(p, id)">
            <span class="swatch" :style="`background:${p.bg};color:${p.accent}`"><b :style="`color:${p.ink};font-family:'${p.headingFont}'`">Aa</b><span class="sw-glyph" x-html="glyphs[p.ornament] || ''"></span></span>
            <span x-text="p.label"></span>
          </button>
        </template>
      </div>

      <h3>Tema saya</h3>
      <div class="presets">
        <template x-for="p in customThemes" :key="p.id">
          <div class="preset" :class="data.theme.preset === p.id && 'on'" role="button" tabindex="0" @click="applyPreset(p, p.id)" @keydown.enter="applyPreset(p, p.id)">
            <span class="swatch" :style="`background:${p.bg};color:${p.accent}`"><b :style="`color:${p.ink};font-family:'${p.headingFont}'`">Aa</b><span class="sw-glyph" x-html="p.ornament === 'custom' ? '' : (glyphs[p.ornament] || '')"></span></span>
            <span class="preset-foot"><span x-text="p.label"></span><button type="button" class="icon danger" title="Hapus tema" @click.stop="deleteTheme(p)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></button></span>
          </div>
        </template>
        <button type="button" class="preset add-theme" @click="saveTheme()">+ Simpan tampilan ini</button>
      </div>

      <div class="theme-preview" :style="`background:${data.theme.bg};color:${data.theme.ink}`">
        <span class="tp-glyph" :style="`color:${data.theme.accent}`" x-html="data.theme.ornament === 'custom' ? (data.theme.ornamentImage ? `<img src='${data.theme.ornamentImage}' alt=''>` : '') : (glyphs[data.theme.ornament] || '')"></span>
        <p :style="`font-family:'${data.theme.bodyFont}';color:${data.theme.accent};font-style:italic`">Label kecil</p>
        <p class="tp-title" :style="`font-family:'${data.theme.headingFont}'`">Judul <span :style="`font-family:'${data.theme.accentFont}';color:${data.theme.accent};font-style:italic`">Penekanan</span></p>
        <p :style="`font-family:'${data.theme.bodyFont}';font-size:18px`">Contoh teks isi.</p>
        <span class="tp-btn" :style="`background:${data.theme.accent};color:${isLight(data.theme.accent) ? '#14110a' : '#fff'}`">Tombol</span>
        <div class="tp-card" :style="`background:${data.theme.card};border-color:${data.theme.ink}22`">Kartu</div>
      </div>

      <h3>Ornamen</h3>
      <div class="orn-pick">
        @foreach ($ornaments as $key => $label)
          <label :class="data.theme.ornament === '{{ $key }}' && 'on'">
            <input type="radio" value="{{ $key }}" x-model="data.theme.ornament" @change="markCustom()">
            <span class="op-glyph" :style="`color:${data.theme.accent}`">@if ($key === 'none')<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M6.5 17.5l11-11" stroke="currentColor" stroke-width="1.4"/></svg>@elseif ($key === 'custom')<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="9" cy="10" r="1.6" fill="currentColor"/><path d="M5 17l5-5 4 4 2-2 3 3" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>@else{!! $glyphs[$key] !!}@endif</span>
            <span>{{ $label }}</span>
          </label>
        @endforeach
      </div>
      <div x-show="data.theme.ornament === 'custom'" class="box">
        @include('admin.partials.image', ['obj' => 'data.theme', 'field' => 'ornamentImage', 'label' => 'gambar', 'shape' => 'square', 'max' => 900, 'png' => true])
        <p class="hint">PNG transparan. Tampil di pojok kanan atas dan di footer.</p>
      </div>
      <label class="field range" x-show="data.theme.ornament !== 'none'">
        <span>Kekuatan <b x-text="`${data.theme.ornamentStrength}%`"></b></span>
        <input type="range" min="0" max="100" step="5" x-model.number="data.theme.ornamentStrength" @input="markCustom()">
      </label>

      <h3>Ikon tab</h3>
      <div class="icon-row" x-show="!data.meta.favicon">
        <span class="icon-prev" :style="`background:${iconBg()};color:${iconFg()};border-color:${iconFg()}73`" x-html="glyphs[iconGlyph()] || ''"></span>
        <div class="orn-pick icon-pick">
          @foreach ($icons as $key => $label)
            <label :class="data.theme.icon === '{{ $key }}' && 'on'">
              <input type="radio" value="{{ $key }}" x-model="data.theme.icon" @change="markCustom()">
              <span class="op-glyph" :style="`color:${data.theme.accent}`">@if ($key === 'auto')<svg viewBox="0 0 24 24"><path d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3M18 3v4h-4M6 21v-4h4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>@else{!! $glyphs[$key === 'star' ? 'none' : $key] !!}@endif</span>
              <span>{{ $label }}</span>
            </label>
          @endforeach
        </div>
      </div>
      <div x-show="!data.meta.favicon">
        <label class="switch"><input type="checkbox" x-model="data.theme.iconOwnColor" @change="if ($event.target.checked) { data.theme.iconBg = data.theme.bg; data.theme.iconColor = data.theme.accent } markCustom()"><span></span> Warna ikon sendiri</label>
        <div class="grid colors" x-show="data.theme.iconOwnColor">
          @foreach (['iconBg' => 'Latar ikon', 'iconColor' => 'Warna ikon'] as $k => $label)
            <label class="field color">
              <span>{{ $label }}</span>
              <div><input type="color" x-model="data.theme.{{ $k }}" @input="markCustom()"><input x-model="data.theme.{{ $k }}" @input="markCustom()" maxlength="7" :class="!isHex(data.theme.{{ $k }}) && 'bad'"></div>
            </label>
          @endforeach
        </div>
      </div>
      <div class="box">
        <p class="hint" style="margin-top:0">Atau pakai gambar sendiri (persegi, min. 192 px).</p>
        @include('admin.partials.image', ['obj' => 'data.meta', 'field' => 'favicon', 'label' => 'ikon', 'shape' => 'square', 'max' => 512])
      </div>

      <h3>Warna</h3>
      <div class="grid colors">
        @foreach (['bg' => 'Latar utama', 'bgSoft' => 'Latar selang-seling', 'card' => 'Latar kartu', 'ink' => 'Teks', 'accent' => 'Aksen'] as $k => $label)
          <label class="field color">
            <span>{{ $label }}</span>
            <div><input type="color" x-model="data.theme.{{ $k }}" @input="markCustom()"><input x-model="data.theme.{{ $k }}" @input="markCustom()" maxlength="7" :class="!isHex(data.theme.{{ $k }}) && 'bad'"></div>
          </label>
        @endforeach
      </div>

      <h3>Font</h3>
      <div class="grid">
        @foreach (['headingFont' => 'Judul & tombol', 'bodyFont' => 'Teks isi', 'accentFont' => 'Kata penekanan'] as $k => $label)
          <label class="field">
            <span>{{ $label }}</span>
            <select x-model="data.theme.{{ $k }}" @change="markCustom(); loadFont(data.theme.{{ $k }})">
              <template x-for="f in fonts" :key="f"><option :value="f" x-text="f" :selected="f === data.theme.{{ $k }}"></option></template>
            </select>
          </label>
        @endforeach
      </div>

      <h3>Efek</h3>
      <label class="switch"><input type="checkbox" x-model="data.theme.sparkles" @change="markCustom()"><span></span> Kilau melayang</label>
      <label class="switch"><input type="checkbox" x-model="data.theme.grain" @change="markCustom()"><span></span> Tekstur butiran</label>
    </section>

    <section x-show="tab === 'hero'">
      <h2>Video &amp; <em>poster</em></h2>

      <div class="radio-row">
        <label><input type="radio" value="none" x-model="data.hero.videoType"> Tanpa video</label>
        <label><input type="radio" value="mp4" x-model="data.hero.videoType"> Upload MP4</label>
        <label><input type="radio" value="youtube" x-model="data.hero.videoType"> Link YouTube</label>
      </div>

      <div x-show="data.hero.videoType === 'mp4'" class="box">
        <p class="hint">Maks. 8 MB biar ringan di HP.</p>
        <video x-show="data.hero.video" :src="data.hero.video" class="video-prev" muted loop playsinline controls></video>
        <div class="img-actions">
          <label class="btn small">
            <span x-text="busy(data.hero, 'video') ? `Mengupload ${pct(data.hero, 'video')}%` : (data.hero.video ? 'Ganti video' : 'Upload video MP4')"></span>
            <input type="file" accept="video/mp4" hidden @change="upload($event, data.hero, 'video', 'video')">
          </label>
          <button type="button" class="btn small ghost" x-show="data.hero.video" @click="data.hero.video = ''">Hapus</button>
        </div>
      </div>

      <div x-show="data.hero.videoType === 'youtube'" class="box">
        <label class="field full"><span>Link YouTube</span><input x-model="data.hero.youtubeUrl" placeholder="https://www.youtube.com/watch?v=..."></label>
        <p class="hint" x-show="data.hero.youtubeUrl && !ytId(data.hero.youtubeUrl)" style="color:var(--danger)">Link belum dikenali. Salin link dari tombol Share di YouTube.</p>
        <img x-show="ytId(data.hero.youtubeUrl)" :src="`https://i.ytimg.com/vi/${ytId(data.hero.youtubeUrl)}/hqdefault.jpg`" class="yt-thumb" alt="">
      </div>

      <h3>Yang tampil di hero</h3>
      <label class="switch"><input type="checkbox" x-model="data.hero.showFacts"><span></span> Tanggal, jam, venue</label>
      <label class="switch"><input type="checkbox" x-model="data.hero.showCountdown"><span></span> Hitung mundur <i class="opt">(butuh Waktu mulai)</i></label>
      <label class="switch"><input type="checkbox" x-model="data.hero.showButtons"><span></span> Tombol program &amp; lirik</label>

      <h3>Poster</h3>
      @include('admin.partials.image', ['obj' => 'data.hero', 'field' => 'poster', 'label' => 'poster', 'shape' => 'wide', 'max' => 1920])
    </section>

    <section x-show="tab === 'urutan'">
      <h2>Urutan &amp; <em>tampilan</em></h2>

      <div class="fixed-row"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 018 0v3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>Hero</div>
      <div class="sort-list" x-sortable="data.sections">
        <template x-for="(s, i) in data.sections" :key="s._k">
          <div class="sec-row sort-item" :class="!s.visible && 'off'">
            <div class="sec-row-head">
              @include('admin.partials.drag')
              <span class="sec-num" x-text="i + 1"></span>
              <strong x-text="sectionName(s.key)"></strong>
              <label class="switch inline"><input type="checkbox" x-model="s.visible"><span></span><em x-text="s.visible ? 'Tampil' : 'Disembunyikan'"></em></label>
            </div>
            <div class="grid" x-show="s.visible">
              <label class="field"><span>Nama di navigasi kanan</span><input x-model="s.navLabel"></label>
              <label class="field"><span>Label kecil di atas judul <i class="opt">(opsional)</i></span><input x-model="s.eyebrow" :placeholder="autoEyebrow(s.key) ? '(otomatis)' : ''"></label>
              <template x-if="!nameTitled(s.key)">
                <label class="field"><span>Judul</span><input x-model="s.title"></label>
              </template>
              <template x-if="!nameTitled(s.key)">
                <label class="field"><span>Kata penekanan <i class="opt">(opsional)</i></span><input x-model="s.titleAccent"></label>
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
      <div class="fixed-row"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 018 0v3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>Footer</div>
    </section>

    <section x-show="tab === 'tertib'">
      <h2>Tata <em>tertib</em></h2>
      <p class="empty" x-show="!data.houseRules.length">Belum ada aturan.</p>
      <div class="sort-list" x-sortable="data.houseRules">
        <template x-for="(r, i) in data.houseRules" :key="r._k">
          <div class="card sort-item">
            <div class="card-head"><strong x-text="`${i + 1}. ${r.title || 'Aturan baru'}`"></strong>@include('admin.partials.tools', ['list' => 'data.houseRules', 'i' => 'i', 'what' => 'aturan ini'])</div>
            <label class="field"><span>Judul</span><input x-model="r.title"></label>
            <label class="field"><span>Penjelasan <i class="opt">(opsional)</i></span><textarea rows="2" x-model="r.text"></textarea></label>
          </div>
        </template>
      </div>
      <button type="button" class="btn add" @click="add(data.houseRules, { title: '', text: '' })">+ Tambah aturan</button>
    </section>

    <section x-show="tab === 'program'">
      <h2>Program <em>konser</em></h2>
      <p class="empty" x-show="!data.program.length">Belum ada sesi.</p>
      <div class="sort-list" x-sortable="data.program">
        <template x-for="(b, bi) in data.program" :key="b._k">
          <div class="card sort-item" :class="b.type === 'intermission' && 'card-break'">
            <div class="card-head">
              <strong x-text="b.type === 'intermission' ? (b.title || 'Istirahat') : `Sesi: ${b.title || '(tanpa judul)'}`"></strong>
              @include('admin.partials.tools', ['list' => 'data.program', 'i' => 'bi', 'what' => 'blok ini'])
            </div>
            <div class="grid">
              <label class="field"><span x-text="b.type === 'intermission' ? 'Teks istirahat' : 'Judul sesi'"></span><input x-model="b.title"></label>
              <label class="field"><span x-text="b.type === 'intermission' ? 'Durasi (opsional)' : 'Jam mulai (opsional)'"></span><input x-model="b.time" :disabled="!b.showTime" :placeholder="b.type === 'intermission' ? 'mis. 15 menit' : 'mis. 19.00 WIB'"></label>
            </div>
            <label class="switch small"><input type="checkbox" x-model="b.showTime"><span></span><em x-text="b.type === 'intermission' ? 'Tampilkan durasi istirahat' : 'Tampilkan jam mulai'"></em></label>
            <template x-if="b.type === 'session'">
              <div class="sub-list" x-sortable="b.items">
                <template x-for="(it, ii) in b.items" :key="it._k">
                  <div class="sub-item sort-item">
                    <div class="grid four">
                      <label class="field"><span>No.</span><input x-model="it.no"></label>
                      <label class="field"><span>Judul karya</span><input x-model="it.title"></label>
                      <label class="field"><span>Komposer <i class="opt">(opsional)</i></span><input x-model="it.composer"></label>
                      <label class="field"><span>Pengisi <i class="opt">(opsional)</i></span><input x-model="it.performer"></label>
                    </div>
                    @include('admin.partials.tools', ['list' => 'b.items', 'i' => 'ii', 'what' => 'karya ini'])
                  </div>
                </template>
                <button type="button" class="btn small add" @click="add(b.items, { no: String(b.items.length + 1), title: '', composer: '', performer: '' })">+ Tambah karya</button>
              </div>
            </template>
          </div>
        </template>
      </div>
      <div class="add-row">
        <button type="button" class="btn add" @click="add(data.program, { type: 'session', title: '', time: '', showTime: true, items: [] })">+ Tambah sesi</button>
        <button type="button" class="btn add" @click="add(data.program, { type: 'intermission', title: 'Istirahat', time: '', showTime: true, items: [] })">+ Tambah istirahat</button>
      </div>
    </section>

    <section x-show="tab === 'tentang'">
      <h2>Tentang <em>karya</em></h2>
      <p class="hint">Pisahkan paragraf dengan baris kosong.</p>
      <label class="field"><span>Isi</span><textarea rows="14" x-model="data.about.body"></textarea></label>
    </section>

    <section x-show="tab === 'lagu'">
      <h2>Lagu &amp; <em>makna</em></h2>
      <p class="empty" x-show="!data.songs.length">Belum ada lagu.</p>
      <div class="sort-list" x-sortable="data.songs">
        <template x-for="(g, gi) in data.songs" :key="g._k">
          <div class="card sort-item">
            <div class="card-head"><strong x-text="`${g.session || 'Kelompok lagu'} (${g.items.length} lagu)`"></strong>@include('admin.partials.tools', ['list' => 'data.songs', 'i' => 'gi', 'what' => 'kelompok lagu ini beserta isinya'])</div>
            <label class="field"><span>Nama kelompok <i class="opt">(opsional, mis. Sesi I)</i></span><input x-model="g.session"></label>
            <div class="sub-list" x-sortable="g.items">
              <template x-for="(s, si) in g.items" :key="s._k">
                <details class="sub-item song-edit sort-item">
                  <summary>
                    <span class="t" x-text="`${s.no ? s.no + '. ' : ''}${s.title || 'Lagu baru'}`"></span>
                    <small x-text="[s.type, s.voice].filter(Boolean).join(', ')"></small>
                    <span @click.prevent.stop>@include('admin.partials.tools', ['list' => 'g.items', 'i' => 'si', 'what' => 'lagu ini', 'dup' => true])</span>
                  </summary>
                  <div class="song-body-edit">
                    <div class="grid four">
                      <label class="field"><span>No. <i class="opt">(ops.)</i></span><input x-model="s.no"></label>
                      <label class="field"><span>Judul</span><input x-model="s.title"></label>
                      <label class="field"><span>Jenis <i class="opt">(opsional)</i></span><input x-model="s.type" placeholder="mis. Chorus, Solo, Duet"></label>
                      <label class="field"><span>Suara / penyanyi <i class="opt">(opsional)</i></span><input x-model="s.voice" placeholder="mis. SATB, Sopran"></label>
                    </div>
                    <div class="grid">
                      <label class="field"><span>Lirik <i class="opt">(opsional)</i></span><textarea rows="8" x-model="s.lyrics"></textarea></label>
                      <label class="field"><span>Terjemahan <i class="opt">(opsional)</i></span><textarea rows="8" x-model="s.translation"></textarea></label>
                    </div>
                    <label class="field"><span>Sumber / keterangan <i class="opt">(opsional)</i></span><input x-model="s.scripture" placeholder="mis. Lukas 2:14, Lagu daerah Jawa Tengah, Ciptaan Opick"></label>
                    <label class="field"><span>Catatan makna <i class="opt">(opsional)</i></span><textarea rows="3" x-model="s.notes"></textarea></label>
                  </div>
                </details>
              </template>
              <button type="button" class="btn small add" @click="add(g.items, { no: String(g.items.length + 1), type: '', voice: '', title: '', lyrics: '', translation: '', scripture: '', notes: '' })">+ Tambah lagu</button>
            </div>
          </div>
        </template>
      </div>
      <button type="button" class="btn add" @click="add(data.songs, { session: '', items: [] })">+ Tambah kelompok lagu</button>
    </section>

    @foreach ([
      'komposer' => ['list' => 'data.composers', 'title' => 'Komposer', 'role' => null, 'years' => true],
      'konduktor' => ['list' => 'data.conductors', 'title' => 'Konduktor', 'role' => 'Peran (mis. Konduktor)', 'years' => false],
      'solois' => ['list' => 'data.soloists', 'title' => 'Solois', 'role' => 'Suara (mis. Sopran)', 'years' => false],
    ] as $tabId => $cfg)
      <section x-show="tab === '{{ $tabId }}'">
        <h2><em>{{ $cfg['title'] }}</em></h2>
        <p class="empty" x-show="!{{ $cfg['list'] }}.length">Belum ada data.</p>
        <div class="sort-list" x-sortable="{{ $cfg['list'] }}">
          <template x-for="(p, i) in {{ $cfg['list'] }}" :key="p._k">
            <div class="card sort-item">
              <div class="card-head"><strong x-text="p.name || 'Nama belum diisi'"></strong>@include('admin.partials.tools', ['list' => $cfg['list'], 'i' => 'i', 'what' => 'orang ini'])</div>
              <div class="person-grid">
                @include('admin.partials.image', ['obj' => 'p', 'field' => 'photo', 'shape' => 'portrait', 'max' => 1000])
                <div>
                  <label class="field"><span>Nama</span><input x-model="p.name"></label>
                  @if ($cfg['role'])<label class="field"><span>{{ $cfg['role'] }} <i class="opt">(opsional)</i></span><input x-model="p.role"></label>@endif
                  @if ($cfg['years'])<label class="field"><span>Tahun hidup <i class="opt">(opsional)</i></span><input x-model="p.years" placeholder="mis. 1685 – 1759"></label>@endif
                  <label class="field"><span>Bio <i class="opt">(opsional)</i></span><textarea rows="5" x-model="p.bio"></textarea></label>
                </div>
              </div>
            </div>
          </template>
        </div>
        <button type="button" class="btn add" @click="add({{ $cfg['list'] }}, { name: '', role: '', years: '', photo: '', bio: '' })">+ Tambah {{ strtolower($cfg['title']) }}</button>
      </section>
    @endforeach

    <section x-show="tab === 'choir'">
      <h2>Profil <em>choir</em></h2>
      <div class="person-grid">
        @include('admin.partials.image', ['obj' => 'data.choir', 'field' => 'photo', 'shape' => 'wide', 'max' => 1800])
        <div>
          <label class="field"><span>Nama</span><input x-model="data.choir.name"></label>
          <label class="field"><span>Profil <i class="opt">(pisahkan paragraf dengan baris kosong)</i></span><textarea rows="8" x-model="data.choir.bio"></textarea></label>
        </div>
      </div>
    </section>

    @foreach ([
      'anggota' => ['data.members', 'Anggota choir', 'Nama suara (mis. Sopran)', 'pemimpin suara', 'anggota'],
      'pengiring' => ['data.accompanists', 'Pengiring', 'Instrumen (mis. Violin I)', 'leader / concert master', 'pemusik'],
    ] as $tabId => [$list, $title, $groupLabel, $starLabel, $person])
      <section x-show="tab === '{{ $tabId }}'">
        <h2><em>{{ $title }}</em></h2>
        <p class="hint">★ = {{ $starLabel }}</p>
        <p class="empty" x-show="!{{ $list }}.length">Belum ada kelompok.</p>
        <div class="sort-list" x-sortable="{{ $list }}">
          <template x-for="(g, gi) in {{ $list }}" :key="g._k">
            <div class="card sort-item">
              <div class="card-head">
                <strong x-text="`${g.group || 'Kelompok baru'} (${g.people.length} orang)`"></strong>
                @include('admin.partials.tools', ['list' => $list, 'i' => 'gi', 'what' => 'kelompok ini beserta semua orangnya'])
              </div>
              <label class="field"><span>{{ $groupLabel }}</span><input x-model="g.group"></label>

              <div class="member-grid" x-sortable="g.people">
                <template x-for="(p, pi) in g.people" :key="p._k">
                  <div class="member sort-item" :class="p.leader && 'lead'">
                    @include('admin.partials.drag')
                    <label class="m-thumb" :style="p.photo ? `background-image:url('${p.photo}')` : ''" :title="p.photo ? 'Ganti foto' : 'Upload foto'">
                      <span x-show="!p.photo && !busy(p, 'photo')">+ Foto</span>
                      <span x-show="busy(p, 'photo')" x-text="`${pct(p, 'photo')}%`"></span>
                      <input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, p, 'photo', 'image', 500)">
                    </label>
                    <input class="m-name-input" x-model="p.name" placeholder="Nama">
                    <div class="m-tools">
                      <label class="m-lead" title="{{ $starLabel }}"><input type="checkbox" x-model="p.leader"> ★</label>
                      <button type="button" class="icon" title="Hapus foto" x-show="p.photo" @click="p.photo = ''">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 9l8 6M16 9l-8 6" stroke="currentColor" stroke-width="1.6"/></svg>
                      </button>
                      <button type="button" class="icon danger" title="Hapus orang ini" @click="remove(g.people, pi, p.name || 'orang ini')">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                      </button>
                    </div>
                  </div>
                </template>
                <button type="button" class="add-member" @click="add(g.people, { name: '', photo: '', leader: false })">+ Tambah {{ $person }}</button>
              </div>

              <details class="bulk">
                <summary>Tambah banyak nama sekaligus</summary>
                <p class="hint">Satu nama per baris, akhiri dengan * untuk {{ $starLabel }}.</p>
                <textarea rows="5" x-model="g._bulk" placeholder="Nama Pertama *&#10;Nama Kedua"></textarea>
                <button type="button" class="btn small" @click="bulkAdd(g)">Tambahkan</button>
              </details>
            </div>
          </template>
        </div>
        <button type="button" class="btn add" @click="add({{ $list }}, { group: '', people: [] })">+ Tambah kelompok</button>
      </section>
    @endforeach

    <section x-show="tab === 'footer'">
      <h2>Footer &amp; <em>sponsor</em></h2>
      <div class="grid">
        <label class="field"><span>Ucapan penutup <i class="opt">(opsional)</i></span><input x-model="data.footer.greeting" placeholder="mis. Selamat Natal 2026"></label>
        <label class="field"><span>Teks hak cipta <i class="opt">(opsional)</i></span><input x-model="data.footer.copyright" placeholder="mis. © 2026 Sanggar Harmoni"></label>
      </div>

      <h3>Yang tampil di footer</h3>
      <div class="opts">
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showGreeting"><span></span><em>Ucapan penutup</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showSocials"><span></span><em>Ikon media sosial</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showContacts"><span></span><em>Kontak</em></label>
        <label class="switch inline small"><input type="checkbox" x-model="data.footer.showSponsors"><span></span><em>Sponsor</em></label>
      </div>

      <h3>Sponsor</h3>
      <div class="sort-list" x-sortable="data.footer.sponsors">
        <template x-for="(s, i) in data.footer.sponsors" :key="s._k">
          <div class="card sort-item" :class="!s.visible && 'off'">
            <div class="card-head">
              <label class="switch inline"><input type="checkbox" x-model="s.visible"><span></span><strong x-text="s.name || 'Sponsor baru'"></strong></label>
              @include('admin.partials.tools', ['list' => 'data.footer.sponsors', 'i' => 'i', 'what' => 'sponsor ini'])
            </div>
            <div class="person-grid">
              @include('admin.partials.image', ['obj' => 's', 'field' => 'logo', 'label' => 'logo', 'shape' => 'logo', 'max' => 800])
              <div>
                <label class="field"><span>Nama sponsor</span><input x-model="s.name"></label>
                <label class="field"><span>Link <i class="opt">(opsional)</i></span><input type="url" x-model="s.url" placeholder="https://"></label>
              </div>
            </div>
          </div>
        </template>
      </div>
      <button type="button" class="btn add" @click="add(data.footer.sponsors, { name: '', logo: '', url: '', visible: true })">+ Tambah sponsor</button>

      <h3>Kontak</h3>
      <div class="sort-list" x-sortable="data.footer.contacts">
        <template x-for="(c, i) in data.footer.contacts" :key="c._k">
          <div class="sub-item sort-item">
            <div class="grid three">
              <label class="field"><span>Label</span><input x-model="c.label" placeholder="mis. WhatsApp"></label>
              <label class="field"><span>Teks</span><input x-model="c.value" placeholder="mis. 0812-xxxx-xxxx"></label>
              <label class="field"><span>Link <i class="opt">(opsional)</i></span><input x-model="c.url" placeholder="https://wa.me/62812… atau mailto:…"></label>
            </div>
            @include('admin.partials.tools', ['list' => 'data.footer.contacts', 'i' => 'i', 'what' => 'kontak ini'])
          </div>
        </template>
      </div>
      <button type="button" class="btn small add" @click="add(data.footer.contacts, { label: '', value: '', url: '' })">+ Tambah kontak</button>

      <h3>Media sosial <i class="opt">(ikon bulat)</i></h3>
      <div class="sort-list" x-sortable="data.footer.socials">
        <template x-for="(s, i) in data.footer.socials" :key="s._k">
          <div class="sub-item sort-item">
            <div class="grid">
              <label class="field"><span>Nama</span>
                <select x-model="s.name">
                  <template x-for="n in ['Instagram','YouTube','TikTok','Facebook','WhatsApp','Website']" :key="n"><option :value="n" x-text="n" :selected="n === s.name"></option></template>
                </select>
              </label>
              <label class="field"><span>Link</span><input type="url" x-model="s.url" placeholder="https://instagram.com/..."></label>
            </div>
            @include('admin.partials.tools', ['list' => 'data.footer.socials', 'i' => 'i', 'what' => 'media sosial ini'])
          </div>
        </template>
      </div>
      <button type="button" class="btn small add" @click="add(data.footer.socials, { name: 'Instagram', url: '' })">+ Tambah media sosial</button>
    </section>

    <section x-show="tab === 'riwayat'">
      <h2>Riwayat <em>simpan</em></h2>
      <p class="hint">30 simpanan terakhir. Memulihkan mengembalikan isi ke draft.</p>
      @if ($revisions->isEmpty())
        <p class="empty">Belum ada riwayat.</p>
      @else
        <ul class="revisions">
          @foreach ($revisions as $rev)
            <li>
              <span><strong>{{ $rev->created_at->timezone(config('app.timezone'))->format('d M Y, H.i') }}</strong> <small class="muted">{{ $rev->note }}</small></span>
              <form method="POST" action="{{ route('admin.restore', [$concert, $rev]) }}" @submit="confirmSubmit($event, 'Pulihkan versi ini ke draft?')">
                @csrf
                <button class="btn small ghost" type="submit">Pulihkan</button>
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
      <button type="button" class="btn ghost" @click="preview()">Pratinjau</button>
      <button type="button" class="btn" @click="save()" :disabled="saving" x-text="saving ? 'Menyimpan…' : 'Simpan'"></button>
      <button type="button" class="btn primary" @click="publish()" :disabled="publishing || saving || (live && !unpublished && !dirty)" x-text="publishing ? 'Menayangkan…' : 'Tayangkan'"></button>
    </div>
  </footer>
</div>
@endsection
