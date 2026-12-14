<section class="band {{ $soft ? 'band-soft' : '' }}" id="members" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap">
    @include('partials.sections._head', ['row' => true])
    <div class="members" id="memberList"></div>
  </div>
</section>
