@extends('admin.layout')
@section('title', __('Undangan') . ' ' . $concert->label())

@push('head')
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
  <script src="{{ asset('assets/admin/undangan.js') }}?v={{ filemtime(public_path('assets/admin/undangan.js')) }}"></script>
@endpush

@php
  $copyAll = $created->map(fn ($g) => $g->name . "\n" . $g->url())->implode("\n\n");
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

  <section class="card">
    <h3 class="tight">{{ __('Template') }}</h3>
    <div class="inline-form">
      <form method="POST" action="{{ route('admin.invitations.template', $concert) }}" class="inv-pick">
        @csrf
        <select name="template_id" onchange="this.form.submit()" aria-label="{{ __('Template') }}">
          @foreach ($groups as $g)
            <optgroup label="{{ __($g['label']) }}">
              @foreach ($g['items'] as $t)<option value="{{ $t->id }}" @selected($template && $template->id === $t->id)>{{ $t->name }}</option>@endforeach
            </optgroup>
          @endforeach
        </select>
        <noscript><button class="btn small" type="submit">{{ __('Pakai') }}</button></noscript>
      </form>
      <a class="btn small ghost" href="{{ route('admin.invitation-templates', ['event' => $concert->id, 'id' => $template?->id]) }}">{{ __('Kelola') }}</a>
    </div>
  </section>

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
    <section class="card inv-new">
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
    <div class="stat-row three">
      <div><strong>{{ $total }}</strong><span>{{ __('Tamu') }}</span></div>
      <div><strong>{{ $opened }}</strong><span>{{ __('Dibuka') }}</span></div>
      <div><strong>{{ $total - $opened }}</strong><span>{{ __('Belum') }}</span></div>
    </div>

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

  <script>
    document.addEventListener('click', function (e) {
      document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
  </script>
</main>
@endsection
