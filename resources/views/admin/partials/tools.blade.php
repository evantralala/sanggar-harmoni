<div class="item-tools">
  @if ($dup ?? false)
    <button type="button" class="icon" title="{{ __('Gandakan') }}" @click="duplicate({{ $list }}, {{ $i }})">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
    </button>
  @endif
  @unless ($nodelete ?? false)
    <button type="button" class="icon danger" title="{{ __('Hapus') }}" @click="remove({{ $list }}, {{ $i }}, {{ Js::from(__($what ?? 'item ini')) }})">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
    </button>
  @endunless
  @include('admin.partials.drag')
</div>
