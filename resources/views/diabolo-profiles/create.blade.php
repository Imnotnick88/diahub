@extends('layouts.app')

@section('title', 'Create your Diabololist profile — DiaHub')
@section('topbar-eyebrow', 'DIABOLOLIST')
@section('topbar-title', 'Create profile')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Diabololist</div>
    <h1 class="display-2 mt-12">Create your profile</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Tell organisers who you are and what you do.
      @if ($needsReview)
        Your profile is reviewed by an administrator before it appears
        in the directory.
      @else
        As an administrator you are the reviewer, so this is published
        to the directory as soon as you save it.
      @endif
    </p>
  </div>
  <a href="{{ route('diabololist.index') }}" class="btn btn-ghost">Not now</a>
</div>

@include('diabolo-profiles._form', [
  'skillLevels' => $skillLevels,
  'accept' => $accept,
])

@endsection
