<section class="band {{ $soft ? 'band-soft' : '' }}" id="accompanists" data-nav="{{ $s['navLabel'] }}">
  <div class="wrap">
    @include('partials.sections._head', ['row' => true])
    <div class="members" id="accompList"></div>
    <p class="legend"><span class="star">*</span> {{ __('leader / concert master') }}</p>
  </div>
</section>
