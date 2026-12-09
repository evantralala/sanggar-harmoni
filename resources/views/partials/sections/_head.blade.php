<header class="sec-head {{ $row ?? false ? 'row' : '' }}">
  <div>
    <p class="eyebrow" data-auto="{{ $s['eyebrow'] === '' ? $s['key'] : '' }}">{{ $s['eyebrow'] }}</p>
    <h2 class="h2">{{ $s['title'] }} @if ($s['titleAccent'] !== '')<em>{{ $s['titleAccent'] }}</em>@endif</h2>
  </div>
</header>
