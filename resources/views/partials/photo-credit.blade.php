{{-- Visible attribution for licensed photos. Expects $path (image_url); optional $class. --}}
@php
  // Paths contain dots, so read the array directly instead of config('image_credits.<path>')
  $credit = filled($path ?? null) ? (config('image_credits')[$path] ?? null) : null;
@endphp
@if($credit)
  <small class="photo-credit {{ $class ?? '' }}">
    Photo: <a href="{{ $credit['source_url'] }}" target="_blank" rel="noopener">{{ $credit['author'] }}</a>,
    <a href="{{ $credit['license_url'] }}" target="_blank" rel="noopener license">{{ $credit['license'] }}</a>
  </small>
@endif
