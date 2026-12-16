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
