<div class="img-field">
  <div class="thumb {{ $shape ?? '' }}" :style="{{ $obj }}.{{ $field }} ? `background-image:url('${ {{ $obj }}.{{ $field }} }')` : ''">
    <span x-show="!{{ $obj }}.{{ $field }}">Belum ada {{ $label ?? 'foto' }}</span>
  </div>
  <div class="img-actions">
    <label class="btn small">
      <span x-text="busy({{ $obj }}, '{{ $field }}') ? `Mengupload ${pct({{ $obj }}, '{{ $field }}')}%` : ({{ $obj }}.{{ $field }} ? 'Ganti {{ $label ?? 'foto' }}' : 'Upload {{ $label ?? 'foto' }}')"></span>
      <input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload($event, {{ $obj }}, '{{ $field }}', 'image', {{ $max ?? 1600 }})">
    </label>
    <button type="button" class="btn small ghost" x-show="{{ $obj }}.{{ $field }}" @click="{{ $obj }}.{{ $field }} = ''">Hapus</button>
  </div>
</div>
