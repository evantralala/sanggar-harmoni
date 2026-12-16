@extends('admin.layout')
@section('title', __('Undangan') . ' ' . $concert->label())

@push('head')
  <link rel="stylesheet" href="{{ \App\Support\ConcertDefaults::presetFontsUrl() }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/lib/quill-2.0.3.snow.css') }}">
  <script src="{{ asset('assets/admin/lib/quill-2.0.3.min.js') }}"></script>
  <script src="{{ asset('assets/admin/undangan.js') }}?v={{ filemtime(public_path('assets/admin/undangan.js')) }}"></script>
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $copyAll = $created->map(fn ($g) => $g->name . "\n" . $g->url())->implode("\n\n");
  $q = ['event' => $concert->id];
  $action = !$fresh && $template ? route('admin.invitation-templates.update', ['template' => $template->id] + $q) : route('admin.invitation-templates.store', $q);
  $boot = ['form' => old('name') !== null ? array_merge($form, array_intersect_key(old(), $form)) : $form, 'marker' => \App\Support\Invitations::MARKER, 'sample' => __('Ibu Dina Pratiwi & Keluarga'), 'sizes' => \App\Support\RichText::SIZES];
  $presetGroups = \App\Support\ConcertDefaults::presetGroups();
  $themeGroup = 'Natal';
  foreach ($presetGroups as $label => $ids) {
    if (in_array($settings['theme'] ?? ($eventTheme['preset'] ?? ''), $ids, true)) $themeGroup = $label;
  }
  $occ = $fresh ? ($form['occasion'] ?? 'umum') : ($template->occasion ?? 'umum');
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')

  <div class="page-head">
    <div>
      <a class="back" href="{{ route('admin.edit', $concert) }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ $concert->label() }}</span>
      </a>
      <h1 class="page-title"><em>{{ __('Undangan') }}</em></h1>
    </div>
    <div class="head-actions">
      <a class="btn ghost" href="{{ route('admin.invitations.export', $concert) }}">{{ __('Unduh CSV') }}</a>
    </div>
  </div>

  @unless ($concert->is_live)
    <p class="alert warn">{{ __('Event belum tayang, tombol di undangan disembunyikan.') }}</p>
  @endunless

  <section class="card" id="template" x-data="{ occ: @js($occ) }">
    <div class="sec-sub">
      <h3 class="tight">{{ __('Template undangan') }}</h3>
      <a class="btn small add" href="{{ route('admin.invitations', ['concert' => $concert, 'baru' => 1]) }}#template">{{ __('+ Template Baru') }}</a>
    </div>
    <div class="chips" role="tablist">
      @foreach ($groups as $key => $g)
        <button type="button" :class="occ === @js($key) && 'on'" @click="occ = @js($key)">{{ __($g['label']) }}</button>
      @endforeach
    </div>
    <form method="POST" action="{{ route('admin.invitations.template', $concert) }}">
      @csrf
      @foreach ($groups as $key => $g)
        <div class="mrow" x-show="occ === @js($key)" @if ($key !== $occ) x-cloak @endif>
          @foreach ($g['items'] as $t)
            <button type="submit" name="template_id" value="{{ $t->id }}" class="mcard {{ !$fresh && $template && $template->id === $t->id ? 'on' : '' }}" aria-pressed="{{ !$fresh && $template && $template->id === $t->id ? 'true' : 'false' }}">
              @include('admin.partials.mini-invite', ['t' => $inviteTheme, 'view' => \App\Support\Invitations::render($t, 'Dina Pratiwi'), 'excerpt' => \App\Support\Invitations::excerpt($t, 'Dina Pratiwi'), 'sample' => 'Dina Pratiwi', 'label' => $t->name])
            </button>
          @endforeach
        </div>
      @endforeach
    </form>

    <hr class="split">

    <form method="POST" action="{{ $action }}" x-data="inviteTemplate()" @submit="sync()">
      @csrf
      <script type="application/json" data-boot>@json($boot)</script>
      <h3 class="tight">{{ $fresh || !$template ? __('Template baru') : $template->name }}</h3>
      <div class="grid">
        <label class="field"><span>{{ __('Nama template') }}</span><input name="name" maxlength="80" required x-model="f.name"></label>
        <label class="field"><span>{{ __('Acara') }}</span>
          <select name="occasion" x-model="f.occasion">
            @foreach (\App\Support\Invitations::OCCASIONS as $k => $label)<option value="{{ $k }}">{{ __($label) }}</option>@endforeach
          </select>
        </label>
      </div>
      <label class="field"><span>{{ __('Sapaan') }}</span><input name="greeting" maxlength="120" x-model="f.greeting"></label>
      <label class="field"><span>{{ __('Judul') }}</span><input name="title" maxlength="120" x-model="f.title"></label>
      <div class="field">
        <span>{{ __('Isi') }}</span>
        <div class="rte"><div class="rte-mount" x-ignore></div></div>
        <input type="hidden" name="body" :value="f.body">
      </div>
      <label class="field"><span>{{ __('Penutup') }}</span><textarea name="closing" rows="2" maxlength="300" x-model="f.closing"></textarea></label>
      <label class="field"><span>{{ __('Teks tombol') }}</span><input name="button" maxlength="40" x-model="f.button" placeholder="{{ __('Lihat acara') }}"></label>
      <div class="field">
        <span>{{ __('Pratinjau') }}</span>
        <div class="tpl-preview">
          <p class="e" x-show="f.greeting" x-text="fill(f.greeting)"></p>
          <p class="n" x-text="sample"></p>
          <p class="t" x-show="f.title" x-text="fill(f.title)"></p>
          <div class="b" x-html="preview()"></div>
          <span class="btnp" x-text="f.button || {{ Js::from(__('Lihat acara')) }}"></span>
          <p class="c" x-show="f.closing" x-text="fill(f.closing)"></p>
        </div>
      </div>
      <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
    </form>

    @if (!$fresh && $template && !$template->isDefault())
      <form method="POST" action="{{ route('admin.invitation-templates.destroy', ['template' => $template->id] + $q) }}" class="form-actions" onsubmit="return confirm({{ Js::from(__('Hapus template :name?', ['name' => $template->name])) }})">
        @csrf<button class="btn small danger" type="submit">{{ __('Hapus template') }}</button>
      </form>
    @endif
  </section>

  <section class="card" id="tampilan" x-data="{ grp: @js($themeGroup) }">
    <h3 class="tight">{{ __('Tampilan undangan') }}</h3>
    <div class="chips">
      @foreach ($presetGroups as $label => $ids)
        <button type="button" :class="grp === @js($label) && 'on'" @click="grp = @js($label)">{{ __($label) }}</button>
      @endforeach
    </div>
    <form method="POST" action="{{ route('admin.invitations.appearance', $concert) }}" class="mrow">
      @csrf
      <button type="submit" name="theme" value="" class="mcard {{ $settings['theme'] === null ? 'on' : '' }}" aria-pressed="{{ $settings['theme'] === null ? 'true' : 'false' }}">
        @include('admin.partials.mini-theme', ['t' => $eventTheme, 'title' => $event, 'accent' => '', 'label' => __('Ikut website')])
      </button>
      @foreach ($presetGroups as $label => $ids)
        @foreach ($ids as $id)
          @php $p = \App\Support\ConcertDefaults::THEME_PRESETS[$id]; @endphp
          <button type="submit" name="theme" value="{{ $id }}" class="mcard {{ $settings['theme'] === $id ? 'on' : '' }}" aria-pressed="{{ $settings['theme'] === $id ? 'true' : 'false' }}" x-show="grp === @js($label)" @if ($label !== $themeGroup) x-cloak @endif>
            @include('admin.partials.mini-theme', ['t' => $p, 'title' => __('Judul'), 'accent' => __('Aksen'), 'label' => __($p['label'])])
          </button>
        @endforeach
      @endforeach
    </form>
    <p class="muted small">{{ __('Pilih tema lain kalau undangan mau beda dari website.') }}</p>
  </section>

  <form method="POST" action="{{ route('admin.invitations.details', $concert) }}" class="card" id="detail" x-data="inviteDetails()">
    @csrf
    <script type="application/json" data-boot>@json(['details' => $details, 'event' => $fromEvent, 'rundown' => $rundown])</script>
    <div class="sec-sub">
      <h3 class="tight">{{ __('Detail acara') }}</h3>
      <button class="btn small ghost" type="button" @click="fromEvent()">{{ __('Ambil dari event') }}</button>
    </div>
    <label class="field"><span>{{ __('Nama acara') }}</span><input name="details[title]" maxlength="160" x-model="d.title"></label>
    <label class="field"><span>{{ __('Keterangan') }}</span><input name="details[subtitle]" maxlength="160" x-model="d.subtitle"></label>
    <div class="grid">
      <label class="field"><span>{{ __('Tanggal') }}</span><input name="details[date]" maxlength="80" x-model="d.date"></label>
      <label class="field"><span>{{ __('Jam') }}</span><input name="details[time]" maxlength="80" x-model="d.time"></label>
    </div>
    <label class="field"><span>{{ __('Venue') }}</span><input name="details[venue]" maxlength="160" x-model="d.venue"></label>
    <label class="field"><span>{{ __('Alamat') }}</span><input name="details[address]" maxlength="240" x-model="d.address"></label>
    <label class="field"><span>{{ __('Link Google Maps') }}</span><input name="details[mapsUrl]" maxlength="500" inputmode="url" x-model="d.mapsUrl" placeholder="https://"></label>
    <div class="field">
      <span>{{ __('Rundown') }}</span>
      <div class="inv-rows">
        <template x-for="(r, i) in rows" :key="r.k">
          <div class="inv-row run-row">
            <input class="run-time" :name="`rundown[${i}][time]`" maxlength="20" x-model="r.time" placeholder="19.00" aria-label="{{ __('Jam') }}">
            <input :name="`rundown[${i}][text]`" maxlength="160" x-model="r.text" placeholder="{{ __('Kegiatan') }}" aria-label="{{ __('Kegiatan') }}">
            <button class="icon" type="button" @click="rows.splice(i, 1)" aria-label="{{ __('Hapus baris') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
          </div>
        </template>
      </div>
      <button class="btn small add" type="button" @click="addRow()" style="justify-self: start">{{ __('+ Tambah rundown') }}</button>
    </div>
    <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
  </form>

  <form method="POST" action="{{ route('admin.invitations.rsvp', $concert) }}" class="card" id="rsvp">
    @csrf
    <h3 class="tight">{{ __('Konfirmasi kehadiran') }}</h3>
    <label class="switch"><input type="checkbox" name="rsvp" value="1" @checked($settings['rsvp'])><span></span> {{ __('Tamu bisa konfirmasi hadir') }}</label>
    <label class="field"><span>{{ __('Maks orang per undangan') }}</span><input type="number" name="rsvpMax" min="1" max="{{ \App\Support\Invitations::RSVP_MAX }}" value="{{ old('rsvpMax', $settings['rsvpMax']) }}" class="num-sm"></label>
    <p class="muted small">{{ __('Terbuka sampai hari acara.') }}</p>
    <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
  </form>

  <form method="POST" action="{{ route('admin.invitations.store', $concert) }}" class="card" x-data="guestRows()">
    @csrf
    <h3 class="tight">{{ __('Tambah tamu') }}</h3>
    <p class="muted small">{{ __('Tempel daftar nama, satu nama per baris.') }}</p>
    <div class="inv-rows">
      <template x-for="(row, i) in rows" :key="row.k">
        <div class="inv-row">
          <input name="names[]" maxlength="120" x-model="row.v" placeholder="{{ __('Nama tamu') }}" @paste="paste($event, i)" @keydown.enter.prevent="add(i)" aria-label="{{ __('Nama tamu') }}">
          <button class="icon" type="button" @click="remove(i)" aria-label="{{ __('Hapus baris') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
        </div>
      </template>
    </div>
    <button class="btn small add" type="button" @click="add()">{{ __('+ Tambah baris') }}</button>
    <div class="form-actions"><button class="btn primary" type="submit">{{ __('Simpan') }}</button></div>
  </form>

  @if ($created->isNotEmpty())
    <section class="card inv-new" id="link-baru">
      <div class="orders-head">
        <h3 class="tight">{{ __(':n link baru', ['n' => $created->count()]) }}</h3>
        <button class="btn small primary" type="button" data-copy="{{ $copyAll }}">{{ __('Salin semua') }}</button>
      </div>
      <div class="link-list">
        @foreach ($created as $g)
          <div class="link-item">
            <div><strong>{{ $g->name }}</strong><code>{{ $g->url() }}</code></div>
            <button class="btn small ghost" type="button" data-copy="{{ $g->url() }}">{{ __('Salin') }}</button>
          </div>
        @endforeach
      </div>
    </section>
  @endif

  <section class="card">
    <div class="orders-head">
      <h3 class="tight">{{ __('Tamu') }}</h3>
      <form method="GET" class="inline-form">
        <input name="q" value="{{ $search }}" placeholder="{{ __('Cari nama') }}">
        <button class="btn small" type="submit">{{ __('Cari') }}</button>
      </form>
    </div>
    @if ($settings['rsvp'])
      <div class="stat-row">
        <div><strong>{{ $total }}</strong><span>{{ __('Tamu') }}</span></div>
        <div><strong>{{ $rsvp['yes'] }}</strong><span>{{ __('Hadir, :n orang', ['n' => $rsvp['people']]) }}</span></div>
        <div><strong>{{ $rsvp['no'] }}</strong><span>{{ __('Tidak hadir') }}</span></div>
        <div><strong>{{ $rsvp['none'] }}</strong><span>{{ __('Belum jawab') }}</span></div>
      </div>
    @else
      <div class="stat-row three">
        <div><strong>{{ $total }}</strong><span>{{ __('Tamu') }}</span></div>
        <div><strong>{{ $opened }}</strong><span>{{ __('Dibuka') }}</span></div>
        <div><strong>{{ $total - $opened }}</strong><span>{{ __('Belum') }}</span></div>
      </div>
    @endif

    <div class="guests">
      @forelse ($guests as $g)
        <article class="guest">
          <div class="guest-main">
            <strong>{{ $g->name }}</strong>
            <code>/u/{{ $g->slug }}</code>
            <small>
              @if ($g->opens > 0)
                <span class="ok-text">{{ __('Dibuka :n kali', ['n' => $g->opens]) }}</span>, {{ __('terakhir :time', ['time' => $g->opened_at?->timezone(config('app.timezone'))->format('d/m H.i')]) }}
              @else
                {{ __('Belum dibuka') }}
              @endif
            </small>
            @if ($settings['rsvp'] || $g->rsvp !== null)<span class="rsvp-chip rsvp-{{ $g->rsvp ?? 'none' }}">{{ $g->rsvpLabel() }}</span>@endif
            <div class="guest-acts">
              <button class="btn small ghost" type="button" data-copy="{{ $g->url() }}">{{ __('Salin link') }}</button>
              <a class="btn small ghost" href="{{ \App\Support\Invitations::whatsapp($g, $view, $event) }}" target="_blank" rel="noopener">{{ __('WhatsApp') }}</a>
            </div>
          </div>
          <details class="more">
            <summary class="btn small ghost" aria-label="{{ __('Lainnya') }}">•••</summary>
            <div class="more-menu">
              <form method="POST" action="{{ route('admin.invitations.update', $g) }}" class="more-edit">
                @csrf
                <input name="name" value="{{ $g->name }}" maxlength="120" required aria-label="{{ __('Nama tamu') }}">
                <button type="submit">{{ __('Simpan nama') }}</button>
              </form>
              <form method="POST" action="{{ route('admin.invitations.destroy', $g) }}" onsubmit="return confirm({{ Js::from(__('Hapus tamu :name? Link undangannya tidak bisa dibuka lagi.', ['name' => $g->name])) }})">
                @csrf<button type="submit" class="danger">{{ __('Hapus') }}</button>
              </form>
            </div>
          </details>
        </article>
      @empty
        <p class="empty">{{ $search !== '' ? __('Tidak ada tamu dengan nama itu.') : __('Belum ada tamu.') }}</p>
      @endforelse
    </div>

    @if ($guests->hasPages())
      <nav class="pager">
        @if ($guests->previousPageUrl())<a class="btn small ghost" href="{{ $guests->previousPageUrl() }}">{{ __('Sebelumnya') }}</a>@endif
        <span class="muted small">{{ __('Halaman') }} {{ $guests->currentPage() }} {{ __('dari') }} {{ $guests->lastPage() }}</span>
        @if ($guests->nextPageUrl())<a class="btn small ghost" href="{{ $guests->nextPageUrl() }}">{{ __('Berikutnya') }}</a>@endif
      </nav>
    @endif
  </section>

  @include('admin.partials.invite-toolbar')

  <script>
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
</main>
@endsection
