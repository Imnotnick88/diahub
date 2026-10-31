{{-- An account's avatar: its picture, with its initials underneath. --}}
<div class="avatar user-avatar {{ ($size ?? '') !== '' ? 'avatar-'.$size : '' }}" @isset($id) id="{{ $id }}" @endisset>
  <span class="initials">{{ $user->initials }}</span>
  @if ($user->photo_url)
    <img src="{{ $user->photo_url }}" alt="" referrerpolicy="no-referrer" onerror="this.remove()">
  @endif
</div>
