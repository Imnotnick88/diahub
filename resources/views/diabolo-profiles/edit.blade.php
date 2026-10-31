@extends('layouts.app')

@section('title', 'Edit your Diabololist profile — DiaHub')
@section('topbar-eyebrow', 'DIABOLOLIST')
@section('topbar-title', 'Edit profile')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Diabololist</div>
    <h1 class="display-2 mt-12">Edit your profile</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Update anything below and submit it again.
    </p>
  </div>
  <a href="{{ route('diabololist.show', $profile) }}" class="btn btn-ghost">Cancel</a>
</div>

{{--
    Warn before editing: an approved profile leaves the directory until re-approved (FR30).
--}}
@if ($profile->isApproved() && $needsReview)
  <div class="card mb-32" style="border-left:3px solid var(--success);">
    <span class="badge badge-live badge-dot">Currently listed</span>
    <p class="text-dim mt-12" style="font-size:13.5px; max-width:620px;">
      Saving a change sends your profile back for review, and it is
      hidden from the directory until an administrator approves the new
      version. Nothing is lost; it simply stops being listed meanwhile.
    </p>
  </div>
@elseif (! $needsReview)
  <div class="card mb-32" style="border-left:3px solid var(--success);">
    <span class="badge badge-live badge-dot">Published on save</span>
    <p class="text-dim mt-12" style="font-size:13.5px; max-width:620px;">
      You are an administrator, so you are the person who would review
      this. Saving publishes it straight to the directory, with you
      recorded as the reviewer.
    </p>
  </div>
@endif

@include('diabolo-profiles._form', [
  'profile' => $profile,
  'skillLevels' => $skillLevels,
  'accept' => $accept,
])

@endsection
