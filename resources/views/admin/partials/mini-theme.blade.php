@php
  $orn = $t['ornament'] ?? 'none';
  $img = $t['ornamentImage'] ?? '';
@endphp
<span class="mp" style="--a: {{ $t['accent'] }}; --b: {{ $t['bg'] }}; --c: {{ $t['card'] }}; --i: {{ $t['ink'] }}; --hf: '{{ $t['headingFont'] }}'; --af: '{{ $t['accentFont'] }}'" aria-hidden="true">
  @if ($orn !== 'none')@include('partials.ornament', ['key' => $orn, 'place' => 'top', 'uid' => 'm', 'img' => $img])@endif
  <span class="t">{{ $title }} @if ($accent !== '')<em>{{ $accent }}</em>@endif</span>
  <span class="bt"></span><span class="bt2"></span><span class="cd"></span>
</span>
<span class="lb"><span>{{ $label }}</span>@if (!empty($small))<small>{{ $small }}</small>@endif</span>
