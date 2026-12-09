<section class="band {{ $soft ? 'band-soft' : '' }}" id="songs" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap narrow">
    @include('partials.sections._head')
    <p class="lead">{{ __('Ketuk judul lagu untuk membuka lirik, terjemahan, dan ceritanya.') }}</p>
    <div class="song-tools"><button class="chip" type="button" id="toggleAll">{{ __('Buka semua') }}</button></div>
    <div id="songList"></div>
  </div>
</section>
