<ol class="tk-steps">
  @foreach ([1 => 'Kursi', 2 => 'Bayar', 3 => 'E-tiket'] as $n => $label)
    <li class="{{ $n < $step ? 'done' : ($n === $step ? 'now' : '') }}" @if ($n === $step) aria-current="step" @endif>
      <b>@if ($n < $step)@include('tickets.partials.icon', ['name' => 'check'])@else{{ $n }}@endif</b><span>{{ __($label) }}</span>
    </li>
  @endforeach
</ol>
