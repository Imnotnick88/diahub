{{-- Profile picture, or initials when none was uploaded. --}}
<div class="avatar {{ $size ?? '' }}"
     style="display:flex; align-items:center; justify-content:center; {{ $style ?? '' }}">
  @if ($profile->photo_url)
    <img src="{{ $profile->photo_url }}" alt="{{ $profile->display_name }}">
  @else
    <span class="mono" style="font-size:{{ ($size ?? '') === 'avatar-lg' ? '24px' : '12px' }}; color:var(--white-dim);">
      {{ $profile->initials }}
    </span>
  @endif
</div>
