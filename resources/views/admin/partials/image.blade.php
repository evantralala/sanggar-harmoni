<div class="img-field">
  <div class="thumb {{ $shape ?? '' }}" :style="{{ $obj }}.{{ $field }} ? `background-image:url('${ {{ $obj }}.{{ $field }} }')` : ''">
    <span x-show="!{{ $obj }}.{{ $field }}">{{ __('Belum ada :item', ['item' => __($label ?? 'foto')]) }}</span>
  </div>
  <div class="img-actions">
    <label class="btn small">
      <span x-text="busy({{ $obj }}, '{{ $field }}') ? t('Mengupload :n%', { n: pct({{ $obj }}, '{{ $field }}') }) : ({{ $obj }}.{{ $field }} ? {{ Js::from(__('Ganti :item', ['item' => __($label ?? 'foto')])) }} : {{ Js::from(__('Upload :item', ['item' => __($label ?? 'foto')])) }})"></span>
      <input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, {{ $obj }}, '{{ $field }}', 'image', {{ $max ?? 1600 }})">
    </label>
    <button type="button" class="btn small ghost" x-show="{{ $obj }}.{{ $field }}" @click="{{ $obj }}.{{ $field }} = ''">{{ __('Hapus') }}</button>
  </div>
</div>
