<section class="band {{ $soft ? 'band-soft' : '' }}" id="members" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap">
    @include('partials.sections._head', ['row' => true])
    <div class="members" id="memberList"></div>
    <p class="legend"><span class="star">*</span> {{ __('pemimpin suara') }}</p>
  </div>
</section>
