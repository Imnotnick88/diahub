{{-- Tutor picture, or initials when none was uploaded. --}}
<div class="avatar {{ $size ?? '' }}"
     style="display:flex; align-items:center; justify-content:center; flex:none;">
  @if ($profile->owner?->photo_url)
    <img src="{{ $profile->owner->photo_url }}" alt="{{ $profile->display_name }}">
  @else
    <span class="mono" style="font-size:{{ ($size ?? '') === 'avatar-lg' ? '20px' : '12px' }}; color:var(--white-dim);">
      {{ $profile->initials }}
    </span>
  @endif
</div>
