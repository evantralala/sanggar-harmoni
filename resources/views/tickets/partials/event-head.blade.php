<div class="tk-event">
  <h1>{{ $meta['title'] }} @if ($meta['titleAccent'])<em>{{ $meta['titleAccent'] }}</em>@endif</h1>
  <p>
    @if ($meta['date'])<span>{{ $meta['date'] }}</span>@endif
    @if ($meta['time'])<span>{{ $meta['time'] }}</span>@endif
    @if ($meta['venue'])<span>{{ $meta['venue'] }}</span>@endif
  </p>
</div>
