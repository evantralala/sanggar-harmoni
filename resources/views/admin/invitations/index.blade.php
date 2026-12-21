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
  $presetGroups = \App\Support\ConcertDefaults::presetGroups();
  $themeId = old('theme', $settings['theme'] ?? '');
  $themeGroup = 'Natal';
  foreach ($presetGroups as $label => $ids) {
    if (in_array($themeId ?: ($eventTheme['preset'] ?? ''), $ids, true)) $themeGroup = $label;
  }
  $selected = (string) old('template_id', $fresh || !$template ? 'new' : $template->id);
  $templates = [];
  foreach ($groups as $g) {
    foreach ($g['items'] as $t) {
      $templates[$t->id] = $t->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button']) + ['own' => !$t->isDefault()];
    }
  }
  $selTpl = $templates[$selected] ?? null;
  $occ = $selTpl['occasion'] ?? ($form['occasion'] ?? 'umum');
  $boot = [
    'templates' => $templates,
    'selected' => $selected,
    'blank' => $form,
    'form' => old('tpl') ? array_merge($form, array_intersect_key((array) old('tpl'), $form)) : ($selTpl ? array_diff_key($selTpl, ['own' => 1]) : $form),
    'marker' => \App\Support\Invitations::MARKER,
    'sample' => __('Ibu Dina Pratiwi & Keluarga'),
    'sizes' => \App\Support\RichText::SIZES,
    'destroy' => route('admin.invitation-templates.destroy', ['template' => '__ID__', 'event' => $concert->id]),
    'confirm' => __('Hapus template :name?'),
    'dirty' => $errors->any(),
  ];
  $rsvpOn = old() ? (bool) old('rsvp') : $settings['rsvp'];
  $detailBoot = ['details' => old('details') ? array_merge($details, (array) old('details')) : $details, 'event' => $fromEvent, 'rundown' => old('rundown') ? array_values((array) old('rundown')) : $rundown];
  $nameBoot = array_values(array_filter((array) old('names', []), fn ($n) => trim((string) $n) !== ''));
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page has-savebar">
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

  <form method="POST" action="{{ route('admin.invitations.save', $concert) }}" id="inviteForm" x-data="inviteForm()" @input="dirty = true" @change="dirty = true" @submit="submit()">
    @csrf
    <script type="application/json" data-boot>@json($boot)</script>

    <section class="card" id="template" x-data="{ occ: @js($occ) }">
      <div class="sec-sub">
        <h3 class="tight">{{ __('Template undangan') }}</h3>
        <button class="btn small add" type="button" @click="newTemplate()">{{ __('+ Template Baru') }}</button>
      </div>
      <div class="chips">
        @foreach ($groups as $key => $g)
          <button type="button" :class="occ === @js($key) && 'on'" @click="occ = @js($key)">{{ __($g['label']) }}</button>
        @endforeach
      </div>
      <input type="hidden" name="template_id" :value="sel">
      @foreach ($groups as $key => $g)
        <div class="mrow" x-show="occ === @js($key)" @if ($key !== $occ) x-cloak @endif>
          @foreach ($g['items'] as $t)
            <button type="button" class="mcard {{ $selected === (string) $t->id ? 'on' : '' }}" :class="sel === '{{ $t->id }}' && 'on'" :aria-pressed="sel === '{{ $t->id }}'" @click="pick('{{ $t->id }}')">
              @include('admin.partials.mini-invite', ['t' => $inviteTheme, 'view' => \App\Support\Invitations::render($t, 'Dina Pratiwi'), 'excerpt' => \App\Support\Invitations::excerpt($t, 'Dina Pratiwi'), 'sample' => 'Dina Pratiwi', 'label' => $t->name])
            </button>
          @endforeach
        </div>
      @endforeach

      <hr class="split">

      <div class="tpl-head">
        <h3 class="tight" x-text="sel === 'new' ? {{ Js::from(__('Template baru')) }} : f.name">{{ $selTpl['name'] ?? __('Template baru') }}</h3>
        <button class="btn small danger" type="button" x-show="own()" x-cloak @click="destroy()">{{ __('Hapus template') }}</button>
      </div>
      <div class="grid">
        <label class="field"><span>{{ __('Nama template') }}</span><input name="tpl[name]" maxlength="80" x-model="f.name" required></label>
        <label class="field"><span>{{ __('Acara') }}</span>
          <select name="tpl[occasion]" x-model="f.occasion">
            @foreach (\App\Support\Invitations::OCCASIONS as $k => $label)<option value="{{ $k }}">{{ __($label) }}</option>@endforeach
          </select>
        </label>
      </div>
      <label class="field"><span>{{ __('Sapaan') }}</span><input name="tpl[greeting]" maxlength="120" x-model="f.greeting"></label>
      <label class="field"><span>{{ __('Judul') }}</span><input name="tpl[title]" maxlength="120" x-model="f.title"></label>
      <div class="field">
        <span>{{ __('Isi') }}</span>
        <div class="rte"><div class="rte-mount" x-ignore></div></div>
        <input type="hidden" name="tpl[body]" :value="f.body">
      </div>
      <label class="field"><span>{{ __('Penutup') }}</span><textarea name="tpl[closing]" rows="2" maxlength="300" x-model="f.closing"></textarea></label>
      <label class="field"><span>{{ __('Teks tombol') }}</span><input name="tpl[button]" maxlength="40" x-model="f.button" placeholder="{{ __('Lihat acara') }}"></label>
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
    </section>

    <section class="card" id="tampilan" x-data="{ grp: @js($themeGroup), theme: @js((string) $themeId) }">
      <h3 class="tight">{{ __('Tampilan undangan') }}</h3>
      <div class="chips">
        @foreach ($presetGroups as $label => $ids)
          <button type="button" :class="grp === @js($label) && 'on'" @click="grp = @js($label)">{{ __($label) }}</button>
        @endforeach
      </div>
      <input type="hidden" name="theme" :value="theme" value="{{ $themeId }}">
      <div class="mrow">
        <button type="button" class="mcard {{ $themeId === '' ? 'on' : '' }}" :class="theme === '' && 'on'" :aria-pressed="theme === ''" @click="theme = ''; dirty = true">
          @include('admin.partials.mini-theme', ['t' => $eventTheme, 'title' => $event, 'accent' => '', 'label' => __('Ikut website')])
        </button>
        @foreach ($presetGroups as $label => $ids)
          @foreach ($ids as $id)
            @php $p = \App\Support\ConcertDefaults::THEME_PRESETS[$id]; @endphp
            <button type="button" class="mcard {{ $themeId === $id ? 'on' : '' }}" :class="theme === @js($id) && 'on'" :aria-pressed="theme === @js($id)" @click="theme = @js($id); dirty = true" x-show="grp === @js($label)" @if ($label !== $themeGroup) x-cloak @endif>
              @include('admin.partials.mini-theme', ['t' => $p, 'title' => __('Judul'), 'accent' => __('Aksen'), 'label' => __($p['label'])])
            </button>
          @endforeach
        @endforeach
      </div>
      <p class="muted small">{{ __('Pilih tema lain kalau undangan mau beda dari website.') }}</p>
    </section>

    <section class="card" id="detail" x-data="inviteDetails()">
      <script type="application/json" data-boot>@json($detailBoot)</script>
      <div class="sec-sub">
        <h3 class="tight">{{ __('Detail acara') }}</h3>
        <button class="btn small ghost" type="button" @click="fromEvent(); dirty = true">{{ __('Ambil dari event') }}</button>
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
              <button class="icon" type="button" @click="rows.splice(i, 1); dirty = true" aria-label="{{ __('Hapus baris') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
            </div>
          </template>
        </div>
        <button class="btn small add" type="button" @click="addRow(); dirty = true" style="justify-self: start">{{ __('+ Tambah rundown') }}</button>
      </div>
    </section>

    <section class="card" id="rsvp">
      <h3 class="tight">{{ __('Konfirmasi kehadiran') }}</h3>
      <label class="switch"><input type="checkbox" name="rsvp" value="1" @checked($rsvpOn)><span></span> {{ __('Tamu bisa konfirmasi hadir') }}</label>
      <p class="muted small">{{ __('Jumlah orang diatur per tamu di Tambah tamu. Terbuka sampai hari acara.') }}</p>
    </section>

    <section class="card" id="tamu-baru" x-data="guestRows(@js($nameBoot))">
      <h3 class="tight">{{ __('Tambah tamu') }}</h3>
      <p class="muted small">{{ __('Tempel daftar nama, satu nama per baris. Isi jumlah orang tiap tamu.') }}</p>
      <div class="inv-rows">
        <template x-for="(row, i) in rows" :key="row.k">
          <div class="inv-row with-slot">
            <input name="names[]" maxlength="120" x-model="row.v" placeholder="{{ __('Nama tamu') }}" @paste="paste($event, i); dirty = true" @keydown.enter.prevent="add(i)" aria-label="{{ __('Nama tamu') }}">
            <label class="slot"><input type="number" name="slots[]" min="1" max="{{ \App\Support\Invitations::RSVP_MAX }}" x-model="row.s" inputmode="numeric" aria-label="{{ __('Jumlah orang') }}"><small>{{ __('orang') }}</small></label>
            <button class="icon" type="button" @click="remove(i); dirty = true" aria-label="{{ __('Hapus baris') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
          </div>
        </template>
      </div>
      <button class="btn small add" type="button" @click="add()">{{ __('+ Tambah baris') }}</button>
    </section>

    <footer class="savebar">
      <p class="save-status" :class="dirty ? 'dirty' : ''" x-text="dirty ? {{ Js::from(__('Ada perubahan belum disimpan')) }} : {{ Js::from(__('Semua tersimpan')) }}">{{ __('Semua tersimpan') }}</p>
      <div class="save-actions"><button class="btn primary" type="submit" :disabled="saving">{{ __('Simpan') }}</button></div>
    </footer>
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
            @if ($settings['rsvp'] || $g->rsvp !== null)<span class="rsvp-chip rsvp-{{ $g->rsvp ?? 'none' }}">{{ $g->statusLabel() }}</span>@endif
            @php $si = $seatInfo[$g->id] ?? null; $canSeat = $seated && $g->rsvp === 'yes' && $si; @endphp
            @if ($canSeat)
              @if (count($si['seats']) >= $si['count'])
                <span class="seat-chip ok">{{ __('Kursi :seats', ['seats' => implode(', ', $si['seats'])]) }}</span>
              @elseif ($si['seats'])
                <span class="seat-chip warn">{{ __('Kursi :seats, :n belum diatur', ['seats' => implode(', ', $si['seats']), 'n' => $si['count'] - count($si['seats'])]) }}</span>
              @else
                <span class="seat-chip warn">{{ __('Kursi belum diatur') }}</span>
              @endif
            @endif
            <div class="guest-acts">
              @if ($canSeat)<a class="btn small" href="{{ route('admin.invitations.seats', $g) }}">{{ __('Atur kursi') }}</a>@endif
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
                <label class="slot"><input type="number" name="slots" value="{{ $g->slots }}" min="1" max="{{ \App\Support\Invitations::RSVP_MAX }}" aria-label="{{ __('Jumlah orang') }}"><small>{{ __('orang') }}</small></label>
                <button type="submit">{{ __('Simpan') }}</button>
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
