@extends('layouts.app')

@section('title', $profile->display_name.' — Diabololist — DiaHub')
@section('topbar-eyebrow', 'DIABOLOLIST')
@section('topbar-title', $profile->display_name)

@push('styles')
<style>
  .profile-head{ display:flex; gap:28px; align-items:flex-start; flex-wrap:wrap; }
  .profile-head .avatar-lg{ width:120px; height:120px; }
  .profile-meta{ flex:1; min-width:260px; }
  .contact-row{ display:grid; grid-template-columns:110px 1fr; gap:10px; padding:11px 0; border-top:1px solid var(--line); font-size:13.5px; }
  .contact-row .k{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); text-transform:uppercase; letter-spacing:.06em; padding-top:3px; }
  .prose{ font-size:13.5px; line-height:1.8; color:var(--white-dim); white-space:pre-line; }
  @media(max-width:700px){ .contact-row{ grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Diabololist</div>
    <h1 class="display-2 mt-12">{{ $profile->display_name }}</h1>
    <p class="text-dim mt-8">{{ $profile->place }}</p>
  </div>
  <div class="flex gap-10" style="flex-wrap:wrap;">
    <a href="{{ route('diabololist.index') }}" class="btn btn-ghost btn-sm">Back to directory</a>
    @if ($canEdit)
      <a href="{{ route('diabololist.edit', $profile) }}" class="btn btn-primary btn-sm">Edit profile</a>
    @endif
  </div>
</div>

{{-- Owners and admins can see unpublished profiles, so show the status. --}}
@unless ($profile->isApproved())
  <div class="card mb-32" style="border-left:3px solid {{ $profile->wasRejected() ? 'var(--danger)' : 'var(--success)' }};">
    <span class="badge" @if ($profile->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
      {{ $profile->status_label }}
    </span>
    <p class="text-dim mt-12" style="font-size:13.5px; max-width:620px;">
      @if ($profile->wasRejected())
        This profile is not listed in the directory.
        @if ($profile->review_note)
          The reviewer wrote: &ldquo;{{ $profile->review_note }}&rdquo;
        @endif
      @else
        This profile is awaiting an administrator's approval and is not
        yet visible to anyone else.
      @endif
    </p>
  </div>
@endunless

<div class="card mb-32">
  <div class="profile-head">
    @include('diabolo-profiles._avatar', ['profile' => $profile, 'size' => 'avatar-lg'])

    <div class="profile-meta">
      <div class="flex gap-10 items-center" style="flex-wrap:wrap;">
        <span class="badge">{{ $profile->skill_level_label }}</span>
        @if ($profile->available_for_events)
          <span class="badge badge-live badge-dot">Available for events</span>
        @else
          <span class="badge">Not taking bookings</span>
        @endif
        @if ($profile->years_active)
          <span class="text-faint mono" style="font-size:11px;">
            {{ $profile->years_active }} {{ Str::plural('year', $profile->years_active) }} playing
          </span>
        @endif
      </div>

      @if ($profile->headline)
        <p class="mt-16" style="font-size:15px; line-height:1.6;">{{ $profile->headline }}</p>
      @endif
    </div>
  </div>
</div>

<div class="grid grid-12 gap-20">

  <div class="card" style="grid-column:span 7;">
    <h3 class="display-3 mb-16">Career history</h3>
    <p class="prose">{{ $profile->career_history }}</p>

    @if ($profile->achievements)
      <div class="string-divider mt-24 mb-24"></div>
      <h3 class="display-3 mb-16">Achievements</h3>
      <p class="prose">{{ $profile->achievements }}</p>
    @endif
  </div>

  {{-- Contact details. --}}
  <div class="card" style="grid-column:span 5;">
    <h3 class="display-3 mb-16">Get in touch</h3>

    @if (! $profile->has_contact_details)
      <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
        No contact details were supplied on this profile.
      </p>
    @elseif (! $showContact)
      <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
        Contact details are shown to signed-in accounts only, which keeps
        performers' addresses off the open web.
      </p>
      <a href="{{ route('login') }}" class="btn btn-primary btn-block mt-24">Sign in to view</a>
    @else
      @if ($profile->contact_email)
        <div class="contact-row">
          <div class="k">Email</div>
          <div><a href="mailto:{{ $profile->contact_email }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $profile->contact_email }}</a></div>
        </div>
      @endif
      @if ($profile->contact_phone)
        <div class="contact-row">
          <div class="k">Phone</div>
          <div>{{ $profile->contact_phone }}</div>
        </div>
      @endif
      @if ($profile->website_url)
        <div class="contact-row">
          <div class="k">Website</div>
          <div><a href="{{ $profile->website_url }}" target="_blank" rel="noopener nofollow" style="text-decoration:underline; text-underline-offset:3px;">{{ Str::limit(preg_replace('#^https?://#', '', $profile->website_url), 34) }}</a></div>
        </div>
      @endif
      @if ($profile->instagram_url)
        <div class="contact-row">
          <div class="k">Instagram</div>
          <div><a href="{{ $profile->instagram_url }}" target="_blank" rel="noopener nofollow" style="text-decoration:underline; text-underline-offset:3px;">Open profile &nearr;</a></div>
        </div>
      @endif
      @if ($profile->youtube_url)
        <div class="contact-row">
          <div class="k">YouTube</div>
          <div><a href="{{ $profile->youtube_url }}" target="_blank" rel="noopener nofollow" style="text-decoration:underline; text-underline-offset:3px;">Open channel &nearr;</a></div>
        </div>
      @endif
    @endif
  </div>

  @if ($nearby->isNotEmpty())
    <div class="card" style="grid-column:span 12;">
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">Also in {{ $profile->location }}</h3>
        <a href="{{ route('diabololist.index', ['location' => $profile->location]) }}" class="btn-text mono" style="font-size:11.5px;">See all &rarr;</a>
      </div>
      <div class="grid grid-4">
        @foreach ($nearby as $other)
          @include('diabolo-profiles._card', ['profile' => $other])
        @endforeach
      </div>
    </div>
  @endif

</div>

@if ($canEdit)
  <div class="card mt-40" style="border-color:rgba(255,107,87,.25);">
    <div class="flex justify-between items-center gap-14" style="flex-wrap:wrap;">
      <div>
        <h3 class="display-3">Remove this profile</h3>
        <p class="text-dim mt-8" style="font-size:13px; max-width:520px;">
          The listing and its picture are deleted. A new profile may be
          created afterwards, but the review history is not kept.
        </p>
      </div>
      <form method="POST" action="{{ route('diabololist.destroy', $profile) }}"
            onsubmit="return confirm('Remove this profile from DiaHub? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger-ghost btn-sm">Remove profile</button>
      </form>
    </div>
  </div>
@endif

@endsection
