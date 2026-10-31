@extends('layouts.app')

@section('title', 'Diabololist — DiaHub')
@section('topbar-eyebrow', 'DIABOLOLIST')
@section('topbar-title', 'Diabololist')

@push('styles')
<style>
  .filter-bar{ display:flex; align-items:center; gap:20px; flex-wrap:wrap; }
  .filter-bar .search-pill{ flex:1; min-width:240px; }
  .filter-bar select{
    background:var(--black-soft); border:1px solid var(--line); border-radius:999px;
    padding:10px 16px; color:var(--white-dim); font-size:12.5px;
  }
  .filter-bar select:focus{ border-color:var(--line-strong); }
  @media(max-width:700px){ .filter-bar .search-pill{ min-width:100%; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 07</div>
    <h1 class="display-2 mt-12">Diabololist</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      A searchable directory of players. Organisers browse skill level,
      career history and contact details directly.
    </p>
  </div>

  @auth
    @if ($myProfile === null)
      <a href="{{ route('diabololist.create') }}" class="btn btn-primary btn-sm">Create my profile
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
      </a>
    @else
      <a href="{{ route('diabololist.show', $myProfile) }}" class="btn btn-ghost btn-sm">My profile</a>
    @endif
  @else
    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in to list yourself</a>
  @endauth
</div>

{{-- The member's own profile, in any state. --}}
@auth
  @if ($myProfile && ! $myProfile->isApproved())
    <div class="card mb-32" style="border-left:3px solid {{ $myProfile->wasRejected() ? 'var(--danger)' : 'var(--success)' }};">
      <div class="flex justify-between items-center gap-14" style="flex-wrap:wrap;">
        <div>
          <span class="badge" @if ($myProfile->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
            {{ $myProfile->status_label }}
          </span>
          <p class="text-dim mt-12" style="font-size:13.5px; max-width:560px;">
            @if ($myProfile->wasRejected())
              Your profile was declined and is not listed.
              @if ($myProfile->review_note)
                The reviewer wrote: &ldquo;{{ $myProfile->review_note }}&rdquo;
              @endif
              It may be corrected and submitted again.
            @else
              Your profile is with an administrator and appears in the
              directory below once it has been approved.
            @endif
          </p>
        </div>
        <div class="flex gap-10">
          <a href="{{ route('diabololist.show', $myProfile) }}" class="btn btn-ghost btn-sm">View</a>
          <a href="{{ route('diabololist.edit', $myProfile) }}" class="btn btn-primary btn-sm">Edit</a>
        </div>
      </div>
    </div>
  @endif
@endauth

{{-- Search and the two filters FR26 asks for. --}}
<form method="GET" action="{{ route('diabololist.index') }}" class="card mb-32" style="padding:20px 26px;">
  <div class="filter-bar">
    <label class="search-pill" for="q">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      <input type="search" id="q" name="q" value="{{ $search }}" placeholder="Search by name or trick specialty">
    </label>

    <div class="flex gap-10" style="flex-wrap:wrap;">
      <select name="level" aria-label="Filter by skill level">
        <option value="all">All skill levels</option>
        @foreach ($skillLevels as $level)
          <option value="{{ $level }}" @selected($activeLevel === $level)>{{ ucfirst($level) }}</option>
        @endforeach
      </select>

      <select name="location" aria-label="Filter by location">
        <option value="all">All locations</option>
        @foreach ($locations as $location)
          <option value="{{ $location }}" @selected($activeLocation === $location)>{{ $location }}</option>
        @endforeach
      </select>

      <button type="submit" class="btn btn-ghost btn-sm">Apply</button>

      @if ($search || $activeLevel !== 'all' || $activeLocation !== 'all')
        <a href="{{ route('diabololist.index') }}" class="btn btn-ghost btn-sm">Clear</a>
      @endif
    </div>
  </div>
</form>

<div class="flex justify-between items-center mb-16" style="flex-wrap:wrap; gap:10px;">
  <div class="eyebrow">
    {{ $profiles->count() }} {{ Str::plural('performer', $profiles->count()) }}
    @if ($profiles->count() !== $publishedCount)
      of {{ $publishedCount }} shown
    @endif
  </div>
</div>

@if ($profiles->isEmpty())
  <div class="card text-dim" style="text-align:center; padding:48px;">
    @if ($publishedCount === 0)
      <p style="font-size:13.5px;">No profiles have been published yet.</p>
      @auth
        @if ($myProfile === null)
          <a href="{{ route('diabololist.create') }}" class="btn btn-primary btn-sm mt-24">Be the first</a>
        @endif
      @else
        <p class="text-faint mt-8" style="font-size:12.5px;">Sign in to add yours.</p>
      @endauth
    @else
      <p style="font-size:13.5px;">No performer matches that search.</p>
      <a href="{{ route('diabololist.index') }}" class="btn btn-ghost btn-sm mt-24">Show everyone</a>
    @endif
  </div>
@else
  <div class="grid grid-4">
    @foreach ($profiles as $profile)
      @include('diabolo-profiles._card', ['profile' => $profile])
    @endforeach
  </div>
@endif

@endsection
