@extends('admin.layout')
@section('title', __('Booklet'))

@push('head')
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $content = $concert->content();
  $shown = $concert->is_live ? $concert->publishedContent() : $content;
  $webSrc = [];
  foreach (\App\Support\Booklet::EDITABLE as $key) $webSrc[$key] = \App\Support\Booklet::fromWeb($shown, $key);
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

  <form class="card bk-set" method="POST" action="{{ route('admin.booklet.save', $concert) }}" x-data="booklet(@js($booklet))" @submit="$refs.data.value = pack()">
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
      <div class="bk-sec" :class="{ off: !s.on, extra: s.custom }">
        <div class="bk-top">
          <button type="button" class="bk-name" @click="open = open === s.key ? '' : s.key">
            <b x-text="s.custom ? t('Halaman tambahan') : hint[s.key].label"></b>
            <small x-text="s.custom ? (s.title || t('Belum ada judul')) : (edited(s) ? t('Diubah untuk booklet') : s.title)"></small>
          </button>
          <button type="button" class="icon" :disabled="i === 0" @click="move(i, -1)" title="{{ __('Naik') }}">&#9650;</button>
          <button type="button" class="icon" :disabled="i === bk.sections.length - 1" @click="move(i, 1)" title="{{ __('Turun') }}">&#9660;</button>
          <label class="switch inline"><input type="checkbox" x-model="s.on"><span></span></label>
        </div>
        <div class="bk-body" x-show="open === s.key" x-cloak>
          <div class="grid">
            <label class="field"><span>{{ __('Label kecil') }}</span><input x-model="s.eyebrow" maxlength="60" :placeholder="s.custom ? '' : hint[s.key].eyebrow"></label>
            <label class="field"><span>{{ __('Judul') }}</span><input x-model="s.title" maxlength="80" :placeholder="s.custom ? '' : hint[s.key].title"></label>
          </div>

          <template x-if="s.custom">
            <div>
              <label class="field"><span>{{ __('Teks') }}</span><textarea x-model="s.text" rows="6" maxlength="4000"></textarea><small class="muted">{{ __('Pisahkan paragraf dengan satu baris kosong.') }}</small></label>
              <div class="bk-photo">
                <span class="bk-thumb" :style="s.photo ? `background-image:url('${s.photo}')` : ''"></span>
                <div>
                  <label class="btn small ghost"><span x-text="busy === s.key ? t('Mengupload...') : (s.photo ? t('Ganti foto') : t('Upload foto'))"></span><input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, s, s.key)"></label>
                  <button type="button" class="btn small ghost" x-show="s.photo" @click="s.photo = ''">{{ __('Hapus foto') }}</button>
                </div>
              </div>
              <div class="field" x-show="s.photo"><span>{{ __('Letak foto') }}</span>
                <div class="bk-seg">
                  <label :class="{ on: s.photoPos === 'top' }"><input type="radio" value="top" x-model="s.photoPos">{{ __('Atas') }}</label>
                  <label :class="{ on: s.photoPos === 'side' }"><input type="radio" value="side" x-model="s.photoPos">{{ __('Samping') }}</label>
                  <label :class="{ on: s.photoPos === 'bottom' }"><input type="radio" value="bottom" x-model="s.photoPos">{{ __('Bawah') }}</label>
                </div>
              </div>
            </div>
          </template>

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

          <template x-if="editable.includes(s.key)">
            <div>
              <p class="bk-note" x-text="edited(s) ? t('Sudah diubah untuk booklet. Web tidak ikut berubah.') : t('Isi ini sama dengan web. Ubah langsung kalau booklet perlu beda.')"></p>
              <template x-if="s.key === 'about'">
                <label class="field"><span>{{ __('Teks') }}</span><textarea x-model="s.content.text" rows="10" maxlength="6000"></textarea><small class="muted">{{ __('Pisahkan paragraf dengan satu baris kosong.') }}</small></label>
              </template>

              <template x-if="s.key === 'rules'">
                <div>
                  <template x-for="(r, ri) in s.content" :key="ri">
                    <div class="bk-item">
                      <div class="bk-item-h"><b x-text="String(ri + 1).padStart(2, '0')"></b><button type="button" class="icon" @click="s.content.splice(ri, 1)" title="{{ __('Hapus') }}">&times;</button></div>
                      <label class="field"><span>{{ __('Judul') }}</span><input x-model="r.title" maxlength="120"></label>
                      <label class="field"><span>{{ __('Teks') }}</span><textarea x-model="r.text" rows="3" maxlength="600"></textarea></label>
                    </div>
                  </template>
                  <button type="button" class="btn small ghost" @click="s.content.push({ title: '', text: '' })">{{ __('+ Tambah poin') }}</button>
                </div>
              </template>

              <template x-if="s.key === 'songs'">
                <div>
                  <template x-for="(r, ri) in s.content" :key="ri">
                    <div class="bk-item">
                      <div class="bk-item-h"><b x-text="r.title || t('Lagu')"></b><button type="button" class="icon" @click="s.content.splice(ri, 1)" title="{{ __('Hapus') }}">&times;</button></div>
                      <div class="grid bk-no"><label class="field"><span>{{ __('No') }}</span><input x-model="r.no" maxlength="6"></label><label class="field"><span>{{ __('Judul') }}</span><input x-model="r.title" maxlength="160"></label></div>
                      <div class="grid"><label class="field"><span>{{ __('Label') }}</span><input x-model="r.tags" maxlength="120" placeholder="Chorus, SATB"></label><label class="field"><span>{{ __('Ayat') }}</span><input x-model="r.ref" maxlength="120"></label></div>
                      <label class="field"><span>{{ __('Keterangan') }}</span><textarea x-model="r.note" rows="3" maxlength="1200"></textarea></label>
                    </div>
                  </template>
                  <button type="button" class="btn small ghost" @click="s.content.push({ no: '', title: '', tags: '', ref: '', note: '' })">{{ __('+ Tambah lagu') }}</button>
                </div>
              </template>

              <template x-if="persons.includes(s.key)">
                <div>
                  <template x-for="(r, ri) in s.content" :key="ri">
                    <div class="bk-item">
                      <div class="bk-item-h"><b x-text="r.name || t('Orang')"></b><button type="button" class="icon" @click="s.content.splice(ri, 1)" title="{{ __('Hapus') }}">&times;</button></div>
                      <div class="bk-photo">
                        <span class="bk-thumb" :style="r.photo ? `background-image:url('${r.photo}')` : ''"></span>
                        <div>
                          <label class="btn small ghost"><span x-text="busy === s.key + ri ? t('Mengupload...') : (r.photo ? t('Ganti foto') : t('Upload foto'))"></span><input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, r, s.key + ri)"></label>
                          <button type="button" class="btn small ghost" x-show="r.photo" @click="r.photo = ''">{{ __('Hapus foto') }}</button>
                        </div>
                      </div>
                      <div class="grid"><label class="field"><span>{{ __('Nama') }}</span><input x-model="r.name" maxlength="120"></label><label class="field"><span>{{ __('Peran') }}</span><input x-model="r.role" maxlength="120"></label></div>
                      <label class="field"><span>{{ __('Teks') }}</span><textarea x-model="r.text" rows="6" maxlength="4000"></textarea></label>
                      <div class="field" x-show="r.photo"><span>{{ __('Foto') }}</span>
                        <div class="bk-seg">
                          <label :class="{ on: r.size === 'auto' }"><input type="radio" value="auto" x-model="r.size">{{ __('Otomatis') }}</label>
                          <label :class="{ on: r.size === 'big' }"><input type="radio" value="big" x-model="r.size">{{ __('Besar') }}</label>
                          <label :class="{ on: r.size === 'small' }"><input type="radio" value="small" x-model="r.size">{{ __('Kecil') }}</label>
                          <label :class="{ on: r.size === 'none' }"><input type="radio" value="none" x-model="r.size">{{ __('Tanpa') }}</label>
                        </div>
                      </div>
                    </div>
                  </template>
                  <button type="button" class="btn small ghost" @click="s.content.push({ name: '', role: '', text: '', photo: '', size: 'auto' })">{{ __('+ Tambah orang') }}</button>
                </div>
              </template>
            </div>
          </template>

          <div class="bk-row"><span>{{ __('Mulai di halaman baru') }}</span><label class="switch inline"><input type="checkbox" x-model="s.newPage"><span></span></label></div>
          <p class="bk-err" x-show="err" x-text="err"></p>
          <div class="bk-acts">
            <button type="button" class="btn small ghost" x-show="edited(s)" @click="useWeb(s)">{{ __('Samakan dengan web') }}</button>
            <button type="button" class="btn small danger" x-show="s.custom" @click="bk.sections.splice(i, 1)">{{ __('Hapus halaman') }}</button>
          </div>
        </div>
      </div>
    </template>

    <button type="button" class="btn ghost bk-add" x-show="bk.sections.filter((x) => x.custom).length < {{ \App\Support\Booklet::MAX_PAGES }}" @click="addPage()">{{ __('+ Tambah halaman') }}</button>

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
      busy: '',
      err: '',
      hint: @js($hint),
      web: @js($webSrc),
      people: @js(\App\Support\Booklet::PEOPLE),
      editable: @js(\App\Support\Booklet::EDITABLE),
      persons: @js(\App\Support\Booklet::PERSONS),
      move(i, d) {
        const list = this.bk.sections;
        const j = i + d;
        if (j < 0 || j >= list.length) return;
        list.splice(j, 0, list.splice(i, 1)[0]);
      },
      init() {
        this.bk.sections.forEach((s) => {
          if (this.editable.includes(s.key) && (s.mode !== 'own' || !s.content)) s.content = this.copy(this.web[s.key]);
          if (!s.custom && this.hint[s.key]) {
            if (s.title === '') s.title = this.hint[s.key].title;
            if (s.eyebrow === '') s.eyebrow = this.hint[s.key].eyebrow;
          }
        });
      },
      copy(v) {
        return JSON.parse(JSON.stringify(v));
      },
      edited(s) {
        return this.editable.includes(s.key) && !!s.content && JSON.stringify(s.content) !== JSON.stringify(this.web[s.key]);
      },
      useWeb(s) {
        s.content = this.copy(this.web[s.key]);
      },
      pack() {
        const out = this.copy(this.bk);
        out.sections.forEach((s) => {
          if (!s.custom && this.hint[s.key]) {
            if (s.title.trim() === this.hint[s.key].title) s.title = '';
            if (s.eyebrow.trim() === this.hint[s.key].eyebrow) s.eyebrow = '';
          }
          if (!this.editable.includes(s.key)) return;
          const own = JSON.stringify(s.content) !== JSON.stringify(this.web[s.key]);
          s.mode = own ? 'own' : 'web';
          if (!own) s.content = null;
        });
        return JSON.stringify(out);
      },
      addPage() {
        const key = 'x' + Date.now().toString(36);
        this.bk.sections.push({ key, custom: true, on: true, eyebrow: '', title: '', text: '', photo: '', photoPos: 'top', newPage: true });
        this.open = key;
      },
      async upload(e, obj, tag) {
        const file = e.target.files && e.target.files[0];
        e.target.value = '';
        if (!file) return;
        this.busy = tag;
        this.err = '';
        const fd = new FormData();
        fd.append('file', file);
        fd.append('kind', 'image');
        fd.append('max', '1600');
        try {
          const res = await fetch(@js(route('admin.upload')), { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
          const json = await res.json().catch(() => ({}));
          if (!res.ok || !json.url) throw new Error(json.message || t('Upload gagal.'));
          obj.photo = json.url;
        } catch (er) {
          this.err = er.message;
        }
        this.busy = '';
      },
    };
  }
</script>
@endsection
