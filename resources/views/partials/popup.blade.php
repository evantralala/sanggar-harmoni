@php
  $pf = $popup['fields'][$popup['template']];
  $btn = $popup['kind'] === 'image' ? $popup['button'] : $pf['button'];
  $href = $popup['link'];
@endphp
<div class="ad-pop" id="adPop" role="dialog" aria-modal="true" aria-label="{{ __('Iklan') }}" hidden>
  <div class="ad-box">
    <button type="button" class="ad-x" data-ad-close aria-label="{{ __('Tutup') }}">&times;</button>
    @if ($popup['kind'] === 'image')
      @if ($href)<a href="{{ $href }}" target="_blank" rel="noopener">@endif
      <img class="ad-img" src="{{ $popup['image'] }}" alt="{{ $btn ?: __('Iklan') }}">
      @if ($href)</a>@endif
      @if ($href && $btn)<a class="ad-btn" href="{{ $href }}" target="_blank" rel="noopener">{{ $btn }}</a>@endif
    @else
      <div class="ad-tpl ad-{{ $popup['template'] }}">
        @if ($popup['template'] === 'promo')
          @if ($pf['tag'] || $pf['big'] || $pf['sub'])
            <div class="band">@if ($pf['tag'])<span>{{ $pf['tag'] }}</span>@endif @if ($pf['big'])<b>{{ $pf['big'] }}</b>@endif @if ($pf['sub'])<span>{{ $pf['sub'] }}</span>@endif</div>
          @endif
        @elseif ($popup['template'] === 'next')
          <div class="art">@if ($pf['tag'])<small>{{ $pf['tag'] }}</small>@endif</div>
        @endif
        <div class="in">
          @if ($popup['template'] === 'info')
            <div class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/></svg></div>
            @if ($pf['tag'])<span class="ad-tag">{{ $pf['tag'] }}</span>@endif
          @endif
          @if ($pf['title'] || $pf['accent'])<h3>{{ $pf['title'] }} @if ($pf['accent'])<em>{{ $pf['accent'] }}</em>@endif</h3>@endif
          @if ($popup['template'] === 'info')
            @php $lines = array_values(array_filter(array_map('trim', explode("\n", $pf['text'])))); @endphp
            @if ($lines)<ul>@foreach ($lines as $line)<li><i></i>{{ $line }}</li>@endforeach</ul>@endif
          @elseif ($pf['text'])
            <p>{!! nl2br(e($pf['text'])) !!}</p>
          @endif
          @if ($popup['template'] === 'promo' && $pf['code'])<div class="ad-code">{{ $pf['code'] }}</div>@endif
          @if ($popup['template'] === 'next' && ($pf['date'] || $pf['time']))
            <div class="when">@if ($pf['date'])<span>{{ $pf['date'] }}</span>@endif @if ($pf['time'])<span>{{ $pf['time'] }}</span>@endif</div>
          @endif
          @if ($btn)
            @if ($href)<a class="ad-btn" href="{{ $href }}" target="_blank" rel="noopener">{{ $btn }}</a>
            @else<button type="button" class="ad-btn" data-ad-close>{{ $btn }}</button>@endif
          @endif
        </div>
      </div>
    @endif
  </div>
</div>
<script>
  (function () {
    var pop = document.getElementById('adPop');
    if (!pop) return;
    var close = function () { pop.hidden = true; document.removeEventListener('keydown', esc); };
    var esc = function (e) { if (e.key === 'Escape') close(); };
    pop.addEventListener('click', function (e) { if (e.target === pop || e.target.closest('[data-ad-close]')) close(); });
    setTimeout(function () { pop.hidden = false; document.addEventListener('keydown', esc); var x = pop.querySelector('.ad-x'); if (x) x.focus({ preventScroll: true }); }, 600);
  })();
</script>
