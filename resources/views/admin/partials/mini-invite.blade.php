<span class="mi" style="--a: {{ $t['accent'] }}; --hf: '{{ $t['headingFont'] }}'; --bf: '{{ $t['bodyFont'] }}'; --af: '{{ $t['accentFont'] }}'" aria-hidden="true">
  @if ($view['greeting'] !== '')<span class="g">{{ $view['greeting'] }}</span>@endif
  <span class="n">{{ $sample }}</span>
  @include('partials.ornament', ['key' => ($t['ornament'] ?? 'none') === 'custom' ? 'none' : ($t['ornament'] ?? 'none'), 'place' => 'glyph', 'img' => ''])
  @if ($view['title'] !== '')<span class="tt">{{ $view['title'] }}</span>@endif
  <span class="bd">{{ $excerpt }}</span>
</span>
<span class="lb"><span>{{ $label }}</span>@if (!empty($small))<small>{{ $small }}</small>@endif</span>
