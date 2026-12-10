@extends('admin.layout')
@section('title', $venue->name)

@push('head')
  <script>
    function venueEditor(init) {
      return {
        name: init.name,
        layout: init.layout,
        rowsInput: init.layout.rows,
        colsInput: init.layout.cols,
        brush: init.layout.categories[0].key,
        painting: false,
        paintValue: null,
        dirty: false,
        status: '',
        statusType: '',
        saving: false,

        init() {
          window.addEventListener('beforeunload', (e) => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
          window.addEventListener('pointerup', () => { this.painting = false; });
          window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); this.save(); }
          });
        },
        touch() { this.dirty = true; this.status = ''; },
        catOf(key) { return this.layout.categories.find((c) => c.key === key); },
        color(key) { const c = this.catOf(key); return c ? c.color : 'transparent'; },
        ink(key) {
          const hex = this.color(key);
          if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return '#14110a';
          const c = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
          return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2] > 0.4 ? '#14110a' : '#ffffff';
        },
        rowLabel(i) {
          let s = '', n = i + 1;
          while (n > 0) { n--; s = String.fromCharCode(65 + (n % 26)) + s; n = Math.floor(n / 26); }
          return s;
        },
        seatNo(r, c) {
          const row = this.layout.cells[r];
          if (!row[c]) return '';
          let n = 0;
          for (let i = 0; i <= c; i++) if (row[i]) n++;
          return n;
        },
        counts() {
          const out = {};
          this.layout.categories.forEach((c) => { out[c.key] = 0; });
          this.layout.cells.forEach((row) => row.forEach((v) => { if (v && out[v] !== undefined) out[v]++; }));
          return out;
        },
        total() { return Object.values(this.counts()).reduce((a, b) => a + b, 0); },
        resize() {
          const rows = Math.max(1, Math.min({{ $maxRows }}, parseInt(this.rowsInput, 10) || 1));
          const cols = Math.max(1, Math.min({{ $maxCols }}, parseInt(this.colsInput, 10) || 1));
          const cells = [];
          for (let r = 0; r < rows; r++) {
            const src = this.layout.cells[r] || cells[r - 1] || [];
            const line = [];
            for (let c = 0; c < cols; c++) line.push(c < src.length ? src[c] : (c > 0 ? line[c - 1] : this.brush));
            cells.push(line);
          }
          this.layout.rows = rows; this.layout.cols = cols; this.layout.cells = cells;
          this.rowsInput = rows; this.colsInput = cols;
          this.touch();
        },
        paintAt(r, c) {
          if (this.layout.cells[r][c] === this.paintValue) return;
          this.layout.cells[r][c] = this.paintValue;
          this.touch();
        },
        down(e, r, c) {
          e.preventDefault();
          this.painting = true;
          this.paintValue = this.layout.cells[r][c] === this.brush ? '' : this.brush;
          this.paintAt(r, c);
        },
        move(e) {
          if (!this.painting) return;
          const el = document.elementFromPoint(e.clientX, e.clientY);
          const cell = el && el.closest('[data-r]');
          if (cell) this.paintAt(+cell.dataset.r, +cell.dataset.c);
        },
        fillRow(r) {
          const v = this.layout.cells[r].every((x) => x === this.brush) ? '' : this.brush;
          this.layout.cells[r] = this.layout.cells[r].map(() => v);
          this.touch();
        },
        fillCol(c) {
          const v = this.layout.cells.every((row) => row[c] === this.brush) ? '' : this.brush;
          this.layout.cells.forEach((row) => { row[c] = v; });
          this.touch();
        },
        fillAll() {
          this.layout.cells = this.layout.cells.map((row) => row.map(() => this.brush));
          this.touch();
        },
        addCategory() {
          if (this.layout.categories.length >= {{ $maxCats }}) return;
          const palette = @json($palette);
          const used = this.layout.categories.map((c) => c.color);
          const color = palette.find((p) => !used.includes(p)) || palette[0];
          let i = this.layout.categories.length + 1, key;
          do { key = 'kategori-' + i++; } while (this.catOf(key));
          this.layout.categories.push({ key, label: t('Kategori :n', { n: this.layout.categories.length + 1 }), color });
          this.brush = key;
          this.touch();
        },
        removeCategory(key) {
          if (this.layout.categories.length <= 1) return;
          const n = this.counts()[key] || 0;
          if (n && !confirm(t(':n kursi kategori ini akan dihapus dari denah. Lanjut?', { n: n }))) return;
          this.layout.categories = this.layout.categories.filter((c) => c.key !== key);
          this.layout.cells = this.layout.cells.map((row) => row.map((v) => (v === key ? '' : v)));
          if (this.brush === key) this.brush = this.layout.categories[0].key;
          this.touch();
        },
        async save() {
          if (this.saving) return;
          this.saving = true;
          this.status = t('Menyimpan');
          this.statusType = '';
          try {
            const res = await fetch(@json(route('admin.venues.update', $venue)), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
              body: JSON.stringify({ name: this.name, layout: this.layout }),
            });
            const body = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(body.message || t('Gagal menyimpan'));
            this.layout = body.layout;
            this.rowsInput = body.layout.rows;
            this.colsInput = body.layout.cols;
            if (!this.catOf(this.brush)) this.brush = body.layout.categories[0].key;
            this.dirty = false;
            this.status = t('Tersimpan');
            this.statusType = 'ok';
          } catch (err) {
            this.status = err.message;
            this.statusType = 'error';
          } finally {
            this.saving = false;
          }
        },
      };
    }
  </script>
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@section('body')
<div x-data="venueEditor(@js(['name' => $venue->name, 'layout' => $layout]))" x-cloak>
  <header class="top">
    <div class="top-left">
      <a class="back" href="{{ route('admin.venues') }}" title="{{ __('Semua denah') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ __('Denah') }}</span>
      </a>
      <strong class="ev-name" x-text="name"></strong>
    </div>
    <div class="top-actions">
      @include('partials.lang-switch')
      <form class="hide-sm" method="POST" action="{{ route('logout') }}">@csrf<button class="btn small ghost" type="submit">{{ __('Keluar') }}</button></form>
    </div>
  </header>

  <main class="page venue-page">
    @include('admin.partials.alerts')

    <section class="card venue-settings">
      <div class="venue-fields">
        <label class="field wide"><span>{{ __('Nama denah') }}</span><input x-model="name" @input="touch()" maxlength="120"></label>
        <label class="field"><span>{{ __('Baris') }}</span><input type="number" min="1" max="{{ $maxRows }}" x-model="rowsInput" @change="resize()"></label>
        <label class="field"><span>{{ __('Kursi per baris') }}</span><input type="number" min="1" max="{{ $maxCols }}" x-model="colsInput" @change="resize()"></label>
        <label class="field wide"><span>{{ __('Tulisan panggung') }}</span><input x-model="layout.stage" @input="touch()" maxlength="40"></label>
      </div>
    </section>

    <section class="card">
      <h3 class="tight">{{ __('Kategori') }}</h3>
      <div class="cat-list">
        <template x-for="cat in layout.categories" :key="cat.key">
          <div class="cat-row">
            <input type="color" x-model="cat.color" @input="touch()" aria-label="{{ __('Warna') }}">
            <input x-model="cat.label" @input="touch()" maxlength="40" aria-label="{{ __('Nama kategori') }}">
            <span class="cat-count" x-text="t(':n kursi', { n: counts()[cat.key] || 0 })"></span>
            <button type="button" class="icon danger" @click="removeCategory(cat.key)" :disabled="layout.categories.length <= 1" aria-label="{{ __('Hapus kategori') }}">
              <svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
          </div>
        </template>
      </div>
      <button type="button" class="btn small add" @click="addCategory()" x-show="layout.categories.length < {{ $maxCats }}">{{ __('+ Tambah kategori') }}</button>
    </section>

    <section class="card">
      <div class="brush-bar">
        <template x-for="cat in layout.categories" :key="cat.key">
          <button type="button" class="brush" :class="brush === cat.key && 'on'" @click="brush = cat.key">
            <i :style="'background:' + cat.color"></i><span x-text="cat.label"></span>
          </button>
        </template>
        <button type="button" class="brush" :class="brush === '' && 'on'" @click="brush = ''"><i class="erase"></i><span>{{ __('Lorong') }}</span></button>
        <span class="brush-tools">
          <button type="button" class="btn small ghost" @click="fillAll()">{{ __('Isi semua') }}</button>
        </span>
      </div>
      <p class="muted small venue-tip">{{ __('Klik atau seret di kursi. Klik huruf baris atau nomor kolom untuk mengisi satu baris atau kolom.') }}</p>

      <div class="venue-map">
        <div class="venue-stage" x-text="layout.stage || t('Panggung')"></div>
        <div class="venue-scroll">
          <div class="venue-grid" :style="'--cols:' + layout.cols" @pointermove="move($event)">
            <div class="vrow head">
              <span></span>
              <template x-for="(x, c) in layout.cells[0]" :key="'h' + c">
                <button type="button" class="col-label" @click="fillCol(c)" x-text="c + 1"></button>
              </template>
            </div>
            <template x-for="(row, r) in layout.cells" :key="'r' + r">
              <div class="vrow">
                <button type="button" class="row-label" @click="fillRow(r)" x-text="rowLabel(r)"></button>
                <template x-for="(v, c) in row" :key="r + '-' + c">
                  <span class="vcell" :class="!v && 'void'" :data-r="r" :data-c="c"
                        :style="v ? 'background:' + color(v) + ';color:' + ink(v) : ''"
                        :title="v ? rowLabel(r) + seatNo(r, c) + ' ' + (catOf(v) ? catOf(v).label : '') : t('Lorong')"
                        @pointerdown="down($event, r, c)" x-text="v ? seatNo(r, c) : ''"></span>
                </template>
              </div>
            </template>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="savebar">
    <span class="save-status" :class="dirty ? 'dirty' : statusType" x-text="dirty ? t('Belum disimpan') : (status || t('Tersimpan'))"></span>
    <span class="muted small" x-text="t(':n kursi', { n: total() })"></span>
    <button type="button" class="btn primary" @click="save()" :disabled="saving">{{ __('Simpan') }}</button>
  </footer>
</div>
@endsection
