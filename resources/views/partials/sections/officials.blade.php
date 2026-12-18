<section class="band {{ $soft ? 'band-soft' : '' }}" id="officials" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap">
    @include('partials.sections._head', ['row' => true])
    <div class="members" id="officialList"></div>
  </div>
</section>
