{{-- One performer's card in the directory grid. --}}
<a href="{{ route('diabololist.show', $profile) }}" class="card card-hover" style="text-align:center; display:block;">

  @include('diabolo-profiles._avatar', [
    'profile' => $profile,
    'size' => 'avatar-lg',
    'style' => 'margin:0 auto 16px;',
  ])

  <div style="font-weight:600; font-size:14.5px;">{{ $profile->display_name }}</div>
  <div class="text-faint mono" style="font-size:11px; margin-top:4px;">{{ $profile->place }}</div>

  <span class="badge mt-14" style="display:inline-block;">{{ $profile->skill_level_label }}</span>

  <div class="string-divider mt-16 mb-16"></div>

  <div class="text-dim" style="font-size:12px; min-height:34px;">
    @if ($profile->headline)
      {{ Str::limit($profile->headline, 60) }}
    @elseif ($profile->years_active)
      {{ $profile->years_active }} {{ Str::plural('year', $profile->years_active) }} playing
    @else
      {{ Str::limit($profile->career_history, 60) }}
    @endif
  </div>

  @unless ($profile->available_for_events)
    <div class="text-faint mono mt-8" style="font-size:10.5px;">Not currently taking bookings</div>
  @endunless
</a>
