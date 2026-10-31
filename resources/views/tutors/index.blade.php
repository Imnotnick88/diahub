@extends('layouts.app')

@section('title', 'Tutor Scheduling — DiaHub')
@section('topbar-eyebrow', 'TUTOR SCHEDULING')
@section('topbar-title', 'Tutor Scheduling')

@push('styles')
<style>
  .tutor-card{ display:flex; flex-direction:column; }
  .tutor-card .bio{ font-size:12.5px; line-height:1.6; flex:1; }
  .tutor-foot{ display:flex; justify-content:space-between; align-items:center; gap:12px; }

  .filter-row{ display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:28px; }
  .filter-row select,
  .filter-row input[type="search"]{
    padding:9px 13px; font-size:12.5px; border-radius:999px;
    border:1px solid var(--line); background:var(--black-card); color:var(--white);
  }

  .slot-tally{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); }
  .slot-tally.has-open{ color:var(--success); }

  .nothing-here{
    border:1px dashed var(--line-strong); border-radius:var(--radius-m);
    padding:40px 28px; text-align:center;
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 04</div>
    <h1 class="display-2 mt-12">Tutor Scheduling</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      Browse tutor availability and book online or in-person sessions in a
      couple of taps.
    </p>
  </div>

  <div class="flex gap-10">
    @auth
      @php($viewer = auth()->user())

      <a href="{{ route('bookings.index') }}" class="btn btn-ghost btn-sm">My bookings</a>

      {{-- Buttons follow the previewed role. --}}
      @if ($viewer->displaysAs('tutor'))
        @if ($viewer->previewing())
          <span class="btn btn-primary btn-sm is-inert" title="A tutor's own listing. Not available while previewing.">
            My listing
          </span>
        @else
          <a href="{{ route('tutors.edit') }}" class="btn btn-primary btn-sm">
            {{ $mine ? 'My listing' : 'Set up my listing' }}
          </a>
        @endif
      @elseif ($viewer->displaysAs('user'))
        <a href="{{ route('tutor-application.create') }}" class="btn btn-primary btn-sm">Become a tutor</a>
      @endif
    @else
      <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in to book</a>
    @endauth
  </div>
</div>

<form method="GET" action="{{ route('tutors.index') }}" class="filter-row">
  <input type="search" name="q" value="{{ $term }}" placeholder="Search tutors…" style="min-width:190px;">

  <select name="level" aria-label="Level taught">
    <option value="all" @selected($level === 'all')>Any level</option>
    @foreach (\App\Models\TutorProfile::SKILL_LEVELS as $option)
      <option value="{{ $option }}" @selected($level === $option)>{{ ucfirst($option) }}</option>
    @endforeach
  </select>

  <select name="mode" aria-label="How lessons are given">
    <option value="all" @selected($mode === 'all')>Online or in person</option>
    @foreach (\App\Models\TutorProfile::MODES as $option)
      <option value="{{ $option }}" @selected($mode === $option)>{{ \App\Models\TutorProfile::labelForMode($option) }}</option>
    @endforeach
  </select>

  <button type="submit" class="btn btn-ghost btn-sm">Filter</button>

  @if ($term !== '' || $level !== 'all' || $mode !== 'all')
    <a href="{{ route('tutors.index') }}" class="btn btn-text btn-sm">Clear</a>
  @endif

  <span class="badge" style="margin-left:auto;">
    {{ $tutors->count() }} of {{ $totalListed }} {{ Str::plural('tutor', $totalListed) }}
  </span>
</form>

@if ($tutors->isEmpty())

  <div class="nothing-here">
    <h2 class="display-3" style="font-size:18px;">
      {{ $totalListed === 0 ? 'No tutors are listed yet' : 'No tutor matches that' }}
    </h2>
    <p class="text-dim mt-8" style="max-width:420px; margin-left:auto; margin-right:auto;">
      @if ($totalListed === 0)
        Tutors appear here once a verified coach has written a listing.
        Verification is handled by an administrator, so every tutor on this
        page has had their teaching evidence checked.
      @else
        Try widening the level or the way lessons are given.
      @endif
    </p>
    @if ($totalListed > 0)
      <a href="{{ route('tutors.index') }}" class="btn btn-ghost btn-sm mt-16">Show every tutor</a>
    @endif
  </div>

@else

  <div class="grid grid-3">
    @foreach ($tutors as $tutor)
      <div class="card card-hover tutor-card">
        <div class="flex items-center gap-14 mb-16">
          @include('tutors._avatar', ['profile' => $tutor, 'size' => 'avatar-lg'])
          <div style="min-width:0;">
            <div style="font-weight:600; font-size:15px;">{{ $tutor->display_name }}</div>
            <div class="text-faint mono" style="font-size:11px; margin-top:4px;">{{ $tutor->summary_line }}</div>
            <div class="rating-line" style="margin-top:6px;">
              @if ($tutor->reviews_count > 0)
                @include('tutors._stars', ['rating' => $tutor->reviews_avg_rating])
                {{ number_format((float) $tutor->reviews_avg_rating, 1) }} ({{ $tutor->reviews_count }})
              @else
                No ratings yet
              @endif
            </div>
            <div class="flex gap-6 mt-8" style="flex-wrap:wrap;">
              @foreach ($tutor->modes() as $offered)
                <span class="badge">{{ \App\Models\TutorProfile::labelForMode($offered) }}</span>
              @endforeach
              <span class="badge">{{ $tutor->skill_level_label }}</span>
            </div>
          </div>
        </div>

        @if ($tutor->headline)
          <p class="mb-8" style="font-size:12.5px; font-weight:500;">{{ $tutor->headline }}</p>
        @endif

        <p class="text-dim bio">{{ Str::limit($tutor->bio, 170) }}</p>

        <div class="string-divider mt-16 mb-16"></div>

        <div class="tutor-foot">
          <div>
            @if ($tutor->rate_label)
              <span class="mono" style="font-size:13px;">{{ $tutor->rate_label }}<span class="text-faint">/hr</span></span>
            @else
              <span class="text-faint" style="font-size:12px;">Rate on request</span>
            @endif
            <div class="slot-tally {{ $tutor->open_slots > 0 ? 'has-open' : '' }}" style="margin-top:4px;">
              {{ $tutor->open_slots }} {{ Str::plural('slot', $tutor->open_slots) }} open
            </div>
          </div>
          <a href="{{ route('tutors.show', $tutor) }}" class="btn btn-ghost btn-sm">View slots</a>
        </div>
      </div>
    @endforeach
  </div>

@endif

@endsection
