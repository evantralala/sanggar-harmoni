@extends('admin.layout')
@section('title', __('Template undangan'))

@push('head')
  <link rel="stylesheet" href="{{ asset('assets/admin/lib/quill-2.0.3.snow.css') }}">
  <script src="{{ asset('assets/admin/lib/quill-2.0.3.min.js') }}"></script>
  <script src="{{ asset('assets/admin/undangan.js') }}?v={{ filemtime(public_path('assets/admin/undangan.js')) }}"></script>
  <script defer src="{{ asset('assets/admin/lib/alpine-3.14.1.min.js') }}"></script>
@endpush

@php
  $q = array_filter(['event' => $event?->id]);
  $action = $template ? route('admin.invitation-templates.update', ['template' => $template->id] + $q) : route('admin.invitation-templates.store', $q);
  $boot = ['form' => old() ? array_merge($form, array_intersect_key(old(), $form)) : $form, 'marker' => \App\Support\Invitations::MARKER, 'sample' => __('Ibu Dina Pratiwi & Keluarga'), 'sizes' => \App\Support\RichText::SIZES];
@endphp

@section('body')
@include('admin.partials.topnav')
<main class="page">
  @include('admin.partials.alerts')

  <div class="page-head">
    <div>
      <a class="back" href="{{ $event ? route('admin.invitations', $event) : route('admin.events') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>{{ $event ? __('Undangan') : __('Event') }}</span>
      </a>
      <h1 class="page-title"><em>{{ __('Template undangan') }}</em></h1>
    </div>
    <div class="head-actions">
      <a class="btn ghost" href="{{ route('admin.invitation-templates', $q + ['baru' => 1]) }}">{{ __('Template baru') }}</a>
    </div>
  </div>

  <section class="card">
    <form method="GET" action="{{ route('admin.invitation-templates') }}">
      @if ($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
      <label class="field">
        <span>{{ __('Template') }}</span>
        <select name="id" onchange="this.form.submit()">
          @unless ($template)<option value="" selected>{{ __('Template baru') }}</option>@endunless
          @foreach ($groups as $g)
            <optgroup label="{{ __($g['label']) }}">
              @foreach ($g['items'] as $t)<option value="{{ $t->id }}" @selected($template && $template->id === $t->id)>{{ $t->name }}</option>@endforeach
            </optgroup>
          @endforeach
        </select>
      </label>
      <noscript><button class="btn small" type="submit">{{ __('Buka') }}</button></noscript>
    </form>
  </section>

  <form method="POST" action="{{ $action }}" class="card" x-data="inviteTemplate()" @submit="sync()">
    @csrf
    <script type="application/json" data-boot>@json($boot)</script>
    <h3 class="tight">{{ $template ? $template->name : __('Template baru') }}</h3>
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

  @if ($template && !$template->isDefault())
    <form method="POST" action="{{ route('admin.invitation-templates.destroy', ['template' => $template->id] + $q) }}" class="form-actions" onsubmit="return confirm({{ Js::from(__('Hapus template :name?', ['name' => $template->name])) }})">
      @csrf<button class="btn small danger" type="submit">{{ __('Hapus template') }}</button>
    </form>
  @endif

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
      <span class="ql-formats">
        <button type="button" class="rte-token" data-token>{{ __('+ Nama tamu') }}</button>
      </span>
    </div>
  </template>
</main>
@endsection
