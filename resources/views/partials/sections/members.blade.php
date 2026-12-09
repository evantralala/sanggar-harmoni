<section class="band {{ $soft ? 'band-soft' : '' }}" id="members" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap">
    @include('partials.sections._head', ['row' => true])
    <div class="members" id="memberList"></div>
    <p class="legend"><span class="star">*</span> pemimpin suara</p>
  </div>
</section>
