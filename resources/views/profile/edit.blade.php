@extends('layouts.app')

@section('title', 'My profile — DiaHub')
@section('topbar-eyebrow', 'MY ACCOUNT')
@section('topbar-title', 'My profile')

@push('styles')
<style>
  .profile-grid{ display:grid; grid-template-columns:minmax(0,1.3fr) minmax(0,1fr); gap:24px; align-items:start; }
  @media(max-width:900px){ .profile-grid{ grid-template-columns:1fr; } }

  .photo-block{ display:flex; align-items:center; gap:22px; flex-wrap:wrap; }
  .photo-block .avatar{ width:112px; height:112px; }
  .photo-actions{ display:flex; flex-direction:column; gap:10px; min-width:200px; flex:1; }
  .photo-actions .file-pick{ position:relative; overflow:hidden; align-self:flex-start; }
  .photo-actions .file-pick input{
    position:absolute; inset:0; opacity:0; cursor:pointer;
  }
  .photo-actions .remove{ display:inline-flex; align-items:center; gap:8px; font-size:12.5px; cursor:pointer; }
  .photo-actions .chosen{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); }

  .read-only{
    padding:11px 14px; border:1px solid var(--line); border-radius:var(--radius-s);
    font-size:13.5px; color:var(--white-dim); background:transparent;
  }

  .facts{ display:grid; grid-template-columns:auto 1fr; gap:12px 18px; font-size:13px; margin:0; }
  .facts dt{ color:var(--white-faint); font-family:var(--font-mono); font-size:11px; padding-top:2px; }
  .facts dd{ margin:0; }

  .side{ display:grid; gap:24px; }

  /* Notification switches */
  .setting{ display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:14px 0; border-top:1px solid var(--line); }
  .setting:first-of-type{ border-top:0; padding-top:0; }
  .setting .what{ font-size:13.5px; font-weight:500; }
  .setting .why{ font-size:12px; color:var(--white-faint); margin-top:4px; line-height:1.5; }
  .switch{ position:relative; flex-shrink:0; width:44px; height:24px; cursor:pointer; }
  .switch input{ position:absolute; opacity:0; width:100%; height:100%; margin:0; cursor:pointer; }
  .switch .track{
    position:absolute; inset:0; border-radius:999px;
    border:1px solid var(--line-strong); background:var(--black-elev);
    transition:background .2s ease;
  }
  .switch .track::after{
    content:""; position:absolute; top:2px; left:2px; width:18px; height:18px;
    border-radius:50%; background:var(--white-faint);
    transition:transform .25s cubic-bezier(.4,0,.2,1), background .2s ease;
  }
  .switch input:checked + .track{ background:var(--white); }
  .switch input:checked + .track::after{ transform:translateX(20px); background:var(--black); }
  .switch input:focus-visible + .track{ outline:2px solid var(--white); outline-offset:2px; }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">My account</div>
    <h1 class="display-2 mt-12">My profile</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      How you appear across DiaHub: your name and picture are shown at the
      top of every page and beside what you post.
    </p>
  </div>
</div>

<div class="profile-grid">

  <div class="card">
    <div class="eyebrow mb-16">Your details</div>

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profile-form">
      @csrf
      @method('PUT')

      {{-- The picture --}}
      <x-field name="photo" label="Profile picture" hint="(JPG, PNG or WebP, up to 2 MB)">
        <div class="photo-block">
          @include('partials._user-avatar', ['user' => $user, 'size' => 'lg', 'id' => 'photo-preview'])

          <div class="photo-actions">
            <span class="btn btn-ghost btn-sm file-pick">
              {{ $user->photo_url ? 'Change picture' : 'Upload a picture' }}
              <input type="file" id="photo" name="photo" accept="{{ $accept }}">
            </span>
            <span class="chosen" id="photo-chosen" hidden></span>

            @if ($user->photo_url)
              <label class="remove">
                <input type="checkbox" name="remove_photo" value="1" id="remove_photo" @checked(old('remove_photo'))>
                <span>Remove my picture and show my initials</span>
              </label>
            @endif
          </div>
        </div>
      </x-field>

      <x-field name="name" label="Display name">
        <input type="text" id="name" name="name" maxlength="80" required
               autocomplete="name"
               value="{{ old('name', $user->name) }}">
      </x-field>

      <div class="field">
        <label>Email <span class="text-faint">(your sign-in, cannot be changed here)</span></label>
        <div class="read-only mono">{{ $user->email }}</div>
      </div>

      <div class="flex gap-10 mt-24" style="flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="{{ route('home') }}" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>

  <div class="side">
  <div class="card">
    <div class="eyebrow mb-16">Account</div>

    <dl class="facts">
      <dt>Role</dt>
      <dd>{{ $user->role_label }}</dd>

      <dt>Member since</dt>
      <dd>{{ $user->created_at?->format('j F Y') ?? '—' }}</dd>
    </dl>

    <div class="string-divider mt-24 mb-16"></div>

    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn btn-ghost btn-sm">Sign out</button>
    </form>
  </div>

  {{-- Booking notifications, each one can be turned off. --}}
  <div class="card">
    <div class="eyebrow mb-16">Booking notifications</div>

    <form method="POST" action="{{ route('profile.notifications') }}">
      @csrf
      @method('PUT')

      <div class="setting">
        <div>
          <div class="what">Notification bell</div>
          <div class="why">Show a count at the top of every page when a booking needs your attention.</div>
        </div>
        <label class="switch" title="Notification bell">
          <input type="checkbox" name="notify_bell" value="1" aria-label="Notification bell" @checked($user->notify_bell ?? true)>
          <span class="track"></span>
        </label>
      </div>

      <div class="setting">
        <div>
          <div class="what">Email updates</div>
          <div class="why">
            Send an email to <span class="mono">{{ $user->email }}</span> when a lesson is requested,
            confirmed, declined or called off.
          </div>
        </div>
        <label class="switch" title="Email updates">
          <input type="checkbox" name="notify_email" value="1" aria-label="Email updates" @checked($user->notify_email ?? true)>
          <span class="track"></span>
        </label>
      </div>

      <button type="submit" class="btn btn-ghost btn-sm mt-16">Save notification settings</button>
    </form>
  </div>
  </div>

</div>

@endsection

@push('scripts')
<script>
// Preview a chosen picture before saving.
(function () {
  var input = document.getElementById('photo');
  var preview = document.getElementById('photo-preview');
  var chosen = document.getElementById('photo-chosen');
  var remove = document.getElementById('remove_photo');

  if (!input || !preview) { return; }

  function showImage(src) {
    var img = preview.querySelector('img');

    if (!src) {
      if (img) { img.remove(); }
      return;
    }

    if (!img) {
      img = document.createElement('img');
      img.alt = '';
      preview.appendChild(img);
    }

    img.src = src;
  }

  var original = preview.querySelector('img') ? preview.querySelector('img').src : null;

  input.addEventListener('change', function () {
    var file = input.files && input.files[0];

    if (!file) {
      chosen.hidden = true;
      showImage(remove && remove.checked ? null : original);
      return;
    }

    chosen.textContent = file.name;
    chosen.hidden = false;

    // Choosing a new picture means the old one is not being removed.
    if (remove) { remove.checked = false; }

    var reader = new FileReader();
    reader.onload = function (event) { showImage(event.target.result); };
    reader.readAsDataURL(file);
  });

  if (remove) {
    remove.addEventListener('change', function () {
      if (remove.checked) {
        input.value = '';
        chosen.hidden = true;
        showImage(null);
      } else {
        showImage(original);
      }
    });
  }
})();
</script>
@endpush
