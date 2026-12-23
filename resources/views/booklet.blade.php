@php
  $d = $content;
  $m = $d['meta'];
  $theme = $d['theme'];
  $orn = $theme['ornament'];
  $tpl = $bk['template'];
  $size = $bk['size'];
  $print = $size === 'a5';
  $plain = fn ($html) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  $paras = fn ($html) => array_values(array_filter(array_map('trim', preg_split('/<\/p>|<br\s*\/?>/i', (string) $html)), fn ($p) => trim(strip_tags($p)) !== ''));
  $web = collect($d['sections'])->keyBy('key');
  $set = collect($bk['sections'])->keyBy('key');
  $people = fn ($groups) => collect($groups)->sum(fn ($g) => count($g['people'] ?? []));
  $songs = collect($d['program'])->flatMap(fn ($b) => collect($b['items'] ?? [])->filter(fn ($i) => !empty($i['song']['show'])))->values();
  $order = collect($bk['sections'])->filter(fn ($s) => $s['on'])->pluck('key')->all();
  $sponsors = collect($d['footer']['sponsors'] ?? [])->filter(fn ($s) => ($s['visible'] ?? true) && trim($s['name'] ?? '') !== '')->values();
  $contacts = collect($d['footer']['contacts'] ?? [])->filter(fn ($c) => trim($c['value'] ?? '') !== '')->values();
  $docTitle = trim($m['title'] . ' ' . ($m['titleAccent'] ?? ''));
  $closing = $bk['closing'] !== '' ? $bk['closing'] : (($d['footer']['showGreeting'] ?? true) ? trim($d['footer']['greeting'] ?? '') : '');
  $welcome = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n|\n/u', $bk['welcome']['text']))));
  $fonts = \App\Support\Booklet::fontsUrl($tpl) ?? \App\Support\ConcertDefaults::fontsUrl($theme);
  $pageSize = ['a5' => 'A4 landscape', 'a4' => 'A4 portrait', 'digital' => '148mm 210mm'][$size];
  $tone = ['welcome' => 'alt', 'rules' => 'accent', 'program' => 'dark', 'about' => 'alt', 'songs' => 'alt', 'composer' => 'dark', 'choir' => 'dark', 'conductor' => 'dark', 'soloists' => 'dark', 'members' => 'alt', 'accompanists' => 'dark', 'officials' => 'accent'];
  $glyph = trim(view('booklet.deco', ['tpl' => $tpl, 'place' => 'glyph', 'orn' => $orn, 'uid' => 'g'])->render());
  $heading = function ($key, $fallback, $label) use ($web, $set, $tone, $glyph) {
      $custom = trim($set[$key]['title'] ?? '');
      if ($custom !== '') {
          $words = preg_split('/\s+/u', $custom);
          $accent = count($words) > 1 ? array_pop($words) : '';
          $main = implode(' ', $words);
      } else {
          $main = trim($web[$key]['title'] ?? '');
          $accent = trim($web[$key]['titleAccent'] ?? '');
          if ($main === '' && $accent === '') {
              $words = preg_split('/\s+/u', $fallback);
              $accent = count($words) > 1 ? array_pop($words) : '';
              $main = implode(' ', $words);
          }
      }
      $eyebrow = trim($set[$key]['eyebrow'] ?? '') ?: (trim($web[$key]['eyebrow'] ?? '') ?: $label);
      return '<div class="blk h" data-new data-tone="' . $tone[$key] . '"><span class="h-no"></span><div class="h-glyph">' . $glyph . '</div><span class="eyebrow">' . e($eyebrow) . '</span><h2>' . e($main) . ($accent !== '' ? ' <em>' . e($accent) . '</em>' : '') . '</h2></div>';
  };
  $initials = function ($name) {
      $w = array_values(array_filter(preg_split('/\s+/u', preg_replace('/[^\p{L}\s]/u', '', (string) $name))));
      return mb_strtoupper(mb_substr($w[0] ?? '', 0, 1) . mb_substr($w[count($w) - 1] ?? '', 0, count($w) > 1 ? 1 : 0));
  };
  $poster = trim((string) ($d['hero']['poster'] ?? ''));
  $silhouette = '<svg class="sil" viewBox="0 0 100 120" aria-hidden="true"><circle cx="50" cy="44" r="21" fill="currentColor"/><path d="M8 120c3-26 20-40 42-40s39 14 42 40z" fill="currentColor"/></svg>';
  $deco = fn ($place, $uid = 'bk') => trim(view('booklet.deco', ['tpl' => $tpl, 'place' => $place, 'orn' => $orn, 'uid' => $uid, 'img' => $theme['ornamentImage'] ?? ''])->render());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ __('Booklet') }} | {{ $docTitle }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="{{ $fonts }}">
  <link rel="stylesheet" href="{{ asset('assets/css/booklet.css') }}?v={{ filemtime(public_path('assets/css/booklet.css')) }}">
  <style>
    :root {
      --t-bg: {{ $theme['bg'] }};
      --t-soft: {{ $theme['bgSoft'] }};
      --t-card: {{ $theme['card'] }};
      --t-ink: {{ $theme['ink'] }};
      --t-accent: {{ $theme['accent'] }};
      --h: "{{ $theme['headingFont'] }}", system-ui, sans-serif;
      --b: "{{ $theme['bodyFont'] }}", Georgia, serif;
      --a: "{{ $theme['accentFont'] }}", Georgia, serif;
      --u: var(--h);
      --kaca: url("{{ asset('assets/booklet/kaca.svg') }}");
    }
    @page { size: {{ $pageSize }}; margin: 0; }
  </style>
</head>
<body class="bk tpl-{{ $tpl }} size-{{ $size }} {{ $print ? 'bk-print' : '' }} {{ $tpl === 'tema' && $theme['sparkles'] ? 'sparkle' : '' }}">
  <div class="bk-bar">
    <div class="bk-bar-in">
      <a class="bk-back" href="{{ $backUrl }}">{{ __('Kembali') }}</a>
      <span class="bk-info">{{ __(\App\Support\Booklet::TEMPLATES[$tpl]) }} | {{ __(\App\Support\Booklet::SIZES[$size]) }}</span>
      <button type="button" class="bk-go" onclick="window.print()">{{ $size === 'digital' ? __('Simpan PDF') : __('Cetak') }}</button>
    </div>
    <p class="bk-tip">{{ ['a5' => __('Pilih kertas A4, mode lanskap, cetak bolak-balik (balik di sisi pendek), skala 100%. Lalu lipat dua.'), 'a4' => __('Pilih kertas A4, mode potret, skala 100%. Bisa juga Simpan sebagai PDF.'), 'digital' => __('Pilih Simpan sebagai PDF di jendela cetak, lalu bagikan file-nya.')][$size] }} <span id="bkCount"></span></p>
  </div>

  <template id="bkGlyph">{!! $glyph !!}</template>
  <div id="bkSource" hidden data-brand="{{ $docTitle }}">
    @if ($bk['cover'])
      <section class="pg cover {{ $poster ? 'has-photo' : '' }}" data-fixed>
        @if ($poster)<div class="cover-photo"><img src="{{ $poster }}" alt=""></div>@else<div class="cover-photo empty">{!! $deco('extra') !!}</div>@endif
        <div class="cover-glow"></div>
        <div class="deco top">{!! $deco('top', 'bc') !!}</div>
        <div class="deco extra">{!! $deco('extra', 'bx') !!}</div>
        <div class="tape t1"></div><div class="tape t2"></div>
        @if (trim($m['brandName'] ?? '') !== '')<p class="brand">{{ $m['brandName'] }}</p>@endif
        <div class="cover-in">
          @if ($m['presenter'])<p class="kicker">{{ $m['presenter'] }}</p>@endif
          <h1>{{ $m['title'] }} @if ($m['titleAccent'])<em>{{ $m['titleAccent'] }}</em>@endif</h1>
          @if ($m['subtitle'])<p class="sub">{{ $m['subtitle'] }}</p>@endif
        </div>
        <div class="cover-facts">
          @if ($m['date'])<div><small>{{ __('Tanggal') }}</small><b>{{ $m['date'] }}</b></div>@endif
          @if ($m['time'])<div><small>{{ __('Jam') }}</small><b>{{ $m['time'] }}</b>@if (trim($m['doorsOpen'] ?? '') !== '')<i>{{ $m['doorsOpen'] }}</i>@endif</div>@endif
          @if ($m['venue'])<div class="wide"><small>{{ __('Tempat') }}</small><b>{{ $m['venue'] }}</b>@if (trim($m['venueAddress'] ?? '') !== '')<i>{{ $m['venueAddress'] }}</i>@endif</div>@endif
        </div>
        <div class="deco bottom">{!! $deco('bottom', 'bc2') !!}</div>
      </section>
    @endif

    @foreach ($order as $key)
      @if ($key === 'welcome' && $welcome)
        {!! $heading('welcome', __('Sambutan'), __('Kata pengantar')) !!}
        @foreach ($welcome as $p)<div class="blk para"><p>{{ $p }}</p></div>@endforeach
        @if ($bk['welcome']['name'] !== '')<div class="blk sign"><b>{{ $bk['welcome']['name'] }}</b>@if ($bk['welcome']['role'] !== '')<span>{{ $bk['welcome']['role'] }}</span>@endif</div>@endif
      @elseif ($key === 'rules' && $d['houseRules'])
        {!! $heading('rules', __('Tata Tertib'), __('Sebelum konser')) !!}
        @foreach ($d['houseRules'] as $r)
          <div class="blk rule"><span class="dot">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><strong>{{ $r['title'] }}</strong>@if ($plain($r['text']))<p>{{ $plain($r['text']) }}</p>@endif</div></div>
        @endforeach
      @elseif ($key === 'program' && $d['program'])
        @php $progHead = $heading('program', __('Susunan Acara'), __('Malam ini')); $sessNo = 0; @endphp
        {!! $progHead !!}
        @foreach ($d['program'] as $b)
          @if (($b['type'] ?? '') === 'intermission')
            <div class="blk break"><span>{{ in_array(trim($b['title'] ?? ''), ['', 'Istirahat'], true) ? __('Istirahat') : $b['title'] }}@if (!empty($b['time']) && ($b['showTime'] ?? true)) <small>{{ preg_match('/^\s*(\d+)\s*menit\s*$/u', $b['time'], $mm) ? __(':n menit', ['n' => $mm[1]]) : $b['time'] }}</small>@endif</span></div>
          @else
            @if ($sessNo++ > 0){!! str_replace('data-new', 'data-cont', $progHead) !!}@endif
            @if (trim($b['title'] ?? '') !== '')<div class="blk sess keep"><span>{{ $b['title'] }}</span>@if (!empty($b['time']) && ($b['showTime'] ?? true))<small>{{ $b['time'] }}</small>@endif</div>@endif
            @foreach ($b['items'] ?? [] as $i)
              <div class="blk item"><span class="num">{{ str_pad($i['no'], 2, '0', STR_PAD_LEFT) }}</span><div class="it"><strong>{{ $i['title'] }}</strong>@if ($i['performer'])<span class="perf">{{ $i['performer'] }}</span>@endif</div>@if ($i['composer'])<span class="by">{{ $i['composer'] }}</span>@endif</div>
            @endforeach
          @endif
        @endforeach
      @elseif ($key === 'about' && $plain($d['about']['body'] ?? ''))
        {!! $heading('about', __('Tentang Konser'), __('Catatan')) !!}
        @foreach ($paras($d['about']['body']) as $p)<div class="blk para {{ $loop->first ? 'lead' : '' }}"><p>{{ $plain($p) }}</p></div>@endforeach
      @elseif ($key === 'songs' && $songs->isNotEmpty())
        {!! $heading('songs', __('Lagu & Makna'), __('Di balik lagu')) !!}
        @foreach ($songs as $i)
          @php $s = $i['song']; @endphp
          <div class="blk song">
            <div class="song-h"><span class="dot">{{ $i['no'] }}</span><strong>{{ $i['title'] }}</strong></div>
            <div class="tags">@foreach (array_filter([$s['type'] ?? '', $s['voice'] ?? '']) as $tg)<span class="tag">{{ $tg }}</span>@endforeach @if (!empty($s['scripture']))<span class="ref">{{ $s['scripture'] }}</span>@endif</div>
            @if ($plain($s['notes'] ?? ''))<p class="note">{{ $plain($s['notes']) }}</p>@endif
          </div>
        @endforeach
      @elseif (in_array($key, ['composer', 'choir', 'conductor', 'soloists'], true))
        @php
          $list = match ($key) { 'composer' => $d['composers'], 'conductor' => $d['conductors'], 'soloists' => $d['soloists'], 'choir' => trim($d['choir']['name'] ?? '') !== '' ? [$d['choir'] + ['role' => '']] : [] };
          $fb = ['composer' => __('Komposer'), 'choir' => __('Tentang Kami'), 'conductor' => __('Konduktor'), 'soloists' => __('Para Solois')][$key];
          $lb = ['composer' => __('Tentang komposer'), 'choir' => __('Profil'), 'conductor' => __('Kenali konduktor'), 'soloists' => __('Kenali solois')][$key];
        @endphp
        @if ($list)
          {!! $heading($key, $fb, $lb) !!}
          @foreach ($list as $p)
            <div class="blk person {{ !empty($p['photo']) ? 'big' : '' }} {{ $loop->even ? 'flip' : '' }}">
              <div class="ph">@if (!empty($p['photo']))<img src="{{ $p['photo'] }}" alt="">@else<span>{{ $initials($p['name']) }}</span>@endif</div>
              <div class="pt">
                @if (!empty($p['role']) || !empty($p['years']))<span class="role">{{ trim(($p['role'] ?? '') . (!empty($p['years']) ? ' ' . $p['years'] : '')) }}</span>@endif
                <strong>{{ $p['name'] }}</strong>
                @foreach ($paras($p['bio'] ?? '') as $para)<p>{{ $plain($para) }}</p>@endforeach
              </div>
            </div>
          @endforeach
        @endif
      @elseif (in_array($key, \App\Support\Booklet::PEOPLE, true) && $people($d[$key]))
        @php
          $fb = ['members' => __('Anggota Choir'), 'accompanists' => __('Para Pengiring'), 'officials' => __('Tim Official')][$key];
          $lb = ['members' => __('Kenali choir'), 'accompanists' => __('Kenali pengiring'), 'officials' => __('Di balik layar')][$key];
          $hasLead = collect($d[$key])->flatMap(fn ($g) => $g['people'] ?? [])->contains(fn ($p) => !empty($p['leader']));
          $photos = ($set[$key]['view'] ?? 'photos') === 'photos';
        @endphp
        {!! $heading($key, $fb, $lb) !!}
        @foreach ($d[$key] as $g)
          @if (count($g['people'] ?? []))
            @if (trim($g['group'] ?? '') !== '')<div class="blk grp keep"><span class="pill">{{ $g['group'] }}</span><small>{{ __(':n orang', ['n' => count($g['people'])]) }}</small></div>@endif
            @if ($photos)
              @foreach (collect($g['people'])->chunk(4) as $row)
                <div class="blk faces">@foreach ($row as $p)<figure>
                  <div class="face">@if (!empty($p['photo']))<img src="{{ $p['photo'] }}" alt="">@else{!! $silhouette !!}@endif @if (!empty($p['leader']))<i class="lead" aria-hidden="true">{!! $glyph !!}</i>@endif</div>
                  <figcaption>{{ $p['name'] }}@if (!empty($p['notes']))<small>{{ implode(', ', $p['notes']) }}</small>@endif</figcaption>
                </figure>@endforeach</div>
              @endforeach
            @else
              @foreach (collect($g['people'])->chunk(2) as $pair)
                <div class="blk names">@foreach ($pair as $p)<span>{{ $p['name'] }}@if (!empty($p['leader']))<i class="lead-i" aria-hidden="true">{!! $glyph !!}</i>@endif @if (!empty($p['notes']))<small>{{ implode(', ', $p['notes']) }}</small>@endif</span>@endforeach</div>
              @endforeach
            @endif
          @endif
        @endforeach
        @if ($hasLead)<div class="blk lead-note"><i class="lead-i">{!! $glyph !!}</i> {{ $key === 'members' ? __('Pemimpin suara') : __('Ketua') }}</div>@endif
      @endif
    @endforeach

    @if ($bk['back'])
      <section class="pg back" data-fixed data-last>
        <div class="cover-glow"></div>
        <div class="deco top">{!! $deco('top', 'bt') !!}</div>
        <div class="back-in">
          <div class="back-glyph">{!! $glyph !!}</div>
          @if ($closing !== '')<p class="greet">{{ $closing }}</p>@endif
          @if (($d['footer']['showContacts'] ?? true) && $contacts->isNotEmpty())
            <div class="contacts">@foreach ($contacts as $c)<span><b>{{ $c['label'] }}</b>{{ $c['value'] }}</span>@endforeach</div>
          @endif
          @if (($d['footer']['showSponsors'] ?? true) && $sponsors->isNotEmpty())
            <span class="pill">{{ __('Didukung oleh') }}</span>
            <div class="sponsors">@foreach ($sponsors as $s)@if (!empty($s['logo']))<img src="{{ $s['logo'] }}" alt="{{ $s['name'] }}">@else<span>{{ $s['name'] }}</span>@endif @endforeach</div>
          @endif
        </div>
        @if (trim($d['footer']['copyright'] ?? '') !== '')<p class="copy">{{ $d['footer']['copyright'] }}</p>@endif
        <div class="deco bottom">{!! $deco('bottom', 'bb') !!}</div>
      </section>
    @endif
  </div>

  <main id="bkOut" class="bk-out"></main>

  <script>
    window.BOOKLET = { size: @json($size), back: {{ $bk['back'] ? 'true' : 'false' }}, blank: @json(__('Catatan')), pages: @json(__(':n halaman')), sheets: @json(__(':n lembar A4')) };
  </script>
  <script src="{{ asset('assets/js/booklet.js') }}?v={{ filemtime(public_path('assets/js/booklet.js')) }}"></script>
</body>
</html>
