<div class="seatmap" @isset($mapId) id="{{ $mapId }}" @endisset>
  <div class="stage">{{ in_array(trim($layout['stage']), ['', 'Panggung'], true) ? __('Panggung') : $layout['stage'] }}</div>
  <div class="seat-scroll">
    <div class="seat-grid" style="--cols: {{ $layout['cols'] }}">
      @foreach ($grid as $row)
        <div class="seat-row">
          <span class="row-label">{{ $row['label'] }}</span>
          @foreach ($row['seats'] as $seat)
            @if ($seat === null)
              <span class="seat gap" aria-hidden="true"></span>
            @else
              @php
                $cat = $cats[$seat['category']];
                $isTaken = isset($takenMap[$seat['id']]);
              @endphp
              <button type="button" class="seat {{ $isTaken ? 'taken' : '' }}" style="--c: {{ $cat['color'] }}; --fg: {{ \App\Support\ConcertDefaults::onColor($cat['color']) }}"
                      data-seat="{{ $seat['id'] }}" data-cat="{{ $seat['category'] }}"
                      @if ($isTaken || !empty($readonly)) disabled @endif
                      aria-label="{{ __('Kursi :seat', ['seat' => $seat['id']]) }}, {{ $cat['label'] }}{{ $isTaken ? ', ' . __('sudah dipesan') : '' }}">
                <span>{{ preg_replace('/^[A-Z]+/', '', $seat['id']) }}</span>
              </button>
            @endif
          @endforeach
          <span class="row-label">{{ $row['label'] }}</span>
        </div>
      @endforeach
    </div>
  </div>
</div>
