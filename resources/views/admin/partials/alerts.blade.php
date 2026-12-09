@if (session('status'))
  <p class="alert ok">{{ session('status') }}</p>
@endif
@if ($errors->any())
  <p class="alert error">{{ $errors->first() }}</p>
@endif
