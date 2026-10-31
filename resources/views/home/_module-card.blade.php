{{-- The inside of a module card on the landing page. --}}
<div class="idx">
  <span>{{ $module['index'] }} / {{ $module['group'] }}</span>
  @unless ($isBuilt)
    <span class="badge" style="font-size:9.5px;">In development</span>
  @endunless
</div>

<div>
  @include('home._icon', ['icon' => $module['icon'], 'stroke' => 1.4])
  <h3>{{ $module['name'] }}</h3>
  <p>{{ $module['blurb'] }}</p>
</div>

<div class="go">
  @if ($isBuilt)
    Open {{ Str::lower($module['name']) }}
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
  @else
    Not yet available
  @endif
</div>
