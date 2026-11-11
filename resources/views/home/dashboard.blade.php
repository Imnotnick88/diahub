@extends('layouts.app')

@section('title', 'Dashboard — DiaHub')
@section('topbar-eyebrow', 'DASHBOARD')
@section('topbar-title', 'Dashboard')

@push('styles')
@include('practice-plans._styles')
<style>
  .stat-link{ display:block; }
  .stat-link:hover{ border-color:var(--line-strong); }
  .stat-card .num{ font-family:var(--font-display); font-size:38px; font-weight:600; line-height:1.1; }
  .stat-card .label{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); text-transform:uppercase; letter-spacing:.08em; }

  .rowlist{ display:flex; flex-direction:column; }
  .rowlist > *{ display:flex; align-items:center; gap:14px; padding:14px 0; border-bottom:1px solid var(--line); }
  .rowlist > *:last-child{ border-bottom:none; }
  .rowlist > *:first-child{ padding-top:0; }

  .thumb{
    width:84px; height:52px; border-radius:8px; flex-shrink:0;
    background:var(--black-elev); background-size:cover; background-position:center;
    display:flex; align-items:center; justify-content:center;
  }
  .thumb svg{ width:16px; height:16px; color:var(--white-faint); }

  /* My records and next session. */
  .rank-place{
    width:46px; height:46px; border-radius:12px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
    font-family:var(--font-display); font-size:16px; font-weight:600;
    border:1px solid var(--line-strong); background:var(--black-elev);
  }
  .rank-place.is-top{ border-color:rgba(217,242,107,.45); color:var(--success); }
  .next-when{ font-family:var(--font-display); font-size:26px; font-weight:600; line-height:1.15; }

  .roadmap{ display:grid; grid-template-columns:repeat(3,1fr); gap:1px; background:var(--line); border:1px solid var(--line); border-radius:var(--radius-m); overflow:hidden; }
  .roadmap > div{ background:var(--black-card); padding:20px 18px; }
  .roadmap h4{ font-size:14px; font-weight:600; margin:12px 0 6px; color:var(--white-dim); }
  .roadmap p{ font-size:12px; color:var(--white-faint); line-height:1.6; }
  .roadmap svg{ width:20px; height:20px; color:var(--white-faint); }

  @media(max-width:1100px){
    .dash-grid > .card{ grid-column:span 12 !important; }
    .roadmap{ grid-template-columns:repeat(2,1fr); }
  }
  @media(max-width:700px){
    .roadmap{ grid-template-columns:1fr; }
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Overview</div>
    <h1 class="display-2 mt-12">{{ $greeting }}, {{ Str::before($user->name, ' ') }}.</h1>
    <p class="text-dim mt-8">Here is where things stand across DiaHub today.</p>
  </div>
  <div class="flex gap-10" style="flex-wrap:wrap;">
    @if ($viewRole === 'admin')
      <a href="{{ route('tutorials.create') }}" class="btn btn-ghost btn-sm">Add a tutorial</a>
      <a href="{{ route('admin.panel') }}" class="btn btn-primary btn-sm">Open admin panel
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    @elseif ($viewRole === 'tutor')
      @include('partials._action', ['href' => route('requests.index'), 'label' => 'My requests', 'class' => 'btn btn-ghost btn-sm'])
      @include('partials._action', ['href' => route('requests.create'), 'label' => 'Propose a tutorial', 'class' => 'btn btn-primary btn-sm'])
    @else
      <a href="{{ route('tutorials.index') }}" class="btn btn-primary btn-sm">Browse tutorials
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    @endif
  </div>
</div>

{{-- Interface preview. --}}
@if ($canPreview && ! $previewing)
  <div class="card card-tight mb-32 flex justify-between items-center gap-14" style="flex-wrap:wrap;">
    <div>
      <div class="eyebrow">Interface preview</div>
      <p class="text-dim mt-8" style="font-size:13px; max-width:520px;">
        See DiaHub as another role sees it. Your own access is not
        affected, and the preview ends whenever you choose.
      </p>
    </div>
    <div class="preview-switch">
      @foreach ($previewableRoles as $role)
        <form method="POST" action="{{ route('preview.start', $role) }}">
          @csrf
          <button type="submit" class="btn btn-ghost btn-sm">View as {{ lcfirst(\App\Models\User::labelFor($role)) }}</button>
        </form>
      @endforeach
    </div>
  </div>
@endif

{{-- Headline figures. --}}
<div class="grid grid-4 mb-32">
  @foreach ($statistics as $statistic)
    @if ($statistic['href'])
      <a href="{{ $statistic['href'] }}" class="card stat-card card-hover stat-link">
        <div class="label">{{ $statistic['label'] }}</div>
        <div class="num">{{ is_int($statistic['value']) ? number_format($statistic['value']) : $statistic['value'] }}</div>
        <div class="text-faint mono" style="font-size:11px;">{{ $statistic['caption'] }}</div>
      </a>
    @else
      <div class="card stat-card">
        <div class="label">{{ $statistic['label'] }}</div>
        <div class="num">{{ is_int($statistic['value']) ? number_format($statistic['value']) : $statistic['value'] }}</div>
        <div class="text-faint mono" style="font-size:11px;">{{ $statistic['caption'] }}</div>
      </div>
    @endif
  @endforeach
</div>

{{-- Personal Practice Plan: this week's sessions from the newest saved plan. --}}
@if ($viewRole !== 'admin')
  <div class="card mb-32">
    <div class="flex justify-between items-center mb-24" style="flex-wrap:wrap; gap:10px;">
      <h3 class="display-3">My practice plan</h3>
      <a href="{{ route('tutorials.plans.index') }}" class="btn-text mono" style="font-size:11.5px;">
        {{ $myPlan ? 'All plans' : 'Build a plan' }} &rarr;
      </a>
    </div>

    @if ($myPlan === null)
      <div class="flex justify-between items-center gap-14" style="flex-wrap:wrap;">
        <p class="text-dim" style="font-size:13px; line-height:1.7; max-width:620px;">
          Tell DiaHub your level, a goal such as "learn 2 diabolos" and how much
          time you have each week, and the AI builds a four-week plan from the
          tutorials in the library. Saved plans are followed from here.
        </p>
        @include('partials._action', ['href' => route('tutorials.plans.index'), 'label' => 'Build my plan', 'class' => 'btn btn-primary btn-sm'])
      </div>
    @else
      <div class="grid grid-12 gap-20 dash-grid">
        <div style="grid-column:span 4;">
          <a href="{{ route('tutorials.plans.show', $myPlan) }}" style="font-size:15px; font-weight:500; text-decoration:underline; text-underline-offset:3px;">{{ $myPlan->title }}</a>
          <div class="text-faint mono mt-8" style="font-size:11px;">
            {{ $myPlan->level_label }} &middot; {{ $myPlan->time_label }}
          </div>
          <div class="flex items-center gap-10 mt-16">
            <div class="plan-bar" style="flex:1;"><span style="width:{{ $myPlan->progressPercent() }}%;"></span></div>
            <span class="mono" style="font-size:12px;">{{ $myPlan->progressPercent() }}%</span>
          </div>
          <p class="text-dim mt-8" style="font-size:12.5px;">
            {{ $myPlan->doneCount() }} of {{ $myPlan->totalSessions() }} sessions done
            &middot; {{ $myPlan->isFinished() ? 'finished' : 'week '.$myPlan->currentWeek().' of 4' }}
          </p>
        </div>

        <div style="grid-column:span 8;">
          @php($upNext = $myPlan->nextSessions(3))
          @if ($upNext === [])
            <p class="text-dim" style="font-size:13px; line-height:1.7;">
              Every session in this plan has been ticked off. Build a new plan
              to keep progressing.
            </p>
          @else
            <div class="eyebrow mb-8" style="font-size:10.5px;">Up next</div>
            @foreach ($upNext as $session)
              @php($tutorial = $myPlanTutorials[$session['tutorial_id']] ?? null)
              <div class="plan-session">
                <div class="plan-thumb" style="width:84px;">
                  @if ($tutorial?->thumbnail_url)
                    <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy">
                  @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10 9l6 3-6 3z"/></svg>
                  @endif
                </div>
                <div style="flex:1; min-width:0;">
                  @if ($tutorial)
                    <a class="t" href="{{ route('tutorials.show', $tutorial) }}" style="display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $tutorial->title }}</a>
                  @else
                    <span class="t">{{ $session['title'] }}</span>
                  @endif
                  <div class="task" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $session['task'] }}</div>
                  <div class="m">Week {{ $session['week'] }} &middot; {{ $session['minutes'] }} min</div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    @endif
  </div>
@endif

{{-- Your progress: records with leaderboard rank, and the next tutor session. --}}
@if ($myRecords !== null)
  <div class="grid grid-12 gap-20 dash-grid mb-32">

    <div class="card" style="grid-column:span 7;">
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">My records</h3>
        <a href="{{ route('records.create') }}" class="btn-text mono" style="font-size:11.5px;">Log a record &rarr;</a>
      </div>

      @if ($myRecords->isEmpty())
        <p class="text-dim" style="font-size:13px; line-height:1.7;">
          None on the leaderboard yet.
          @if ($pendingRecordCount > 0)
            {{ $pendingRecordCount }} {{ Str::plural('record', $pendingRecordCount) }} waiting to be checked by an administrator.
          @else
            Log your best run with a video, and it joins the board once it has been checked.
          @endif
        </p>
      @else
        <div class="rowlist">
          @foreach ($myRecords as $record)
            <a href="{{ route('records.index', ['trick' => $record['trick']]) }}" style="color:inherit;">
              <div class="rank-place {{ $record['rank'] <= 3 ? 'is-top' : '' }}">#{{ $record['rank'] }}</div>
              <div style="flex:1; min-width:0;">
                <div style="font-size:13.5px; font-weight:500;">{{ $record['trick'] }}</div>
                <div class="text-faint mono" style="font-size:11px;">
                  {{ number_format($record['catches']) }} catches &middot; place {{ $record['rank'] }} of {{ $record['of'] }}
                </div>
              </div>
            </a>
          @endforeach
        </div>
        @if ($pendingRecordCount > 0)
          <p class="text-faint mt-16" style="font-size:11.5px;">
            {{ $pendingRecordCount }} more {{ Str::plural('record', $pendingRecordCount) }} waiting to be checked.
          </p>
        @endif
      @endif
    </div>

    <div class="card" style="grid-column:span 5;">
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">Next session</h3>
        <a href="{{ route('bookings.index') }}" class="btn-text mono" style="font-size:11.5px;">My bookings &rarr;</a>
      </div>

      @if ($nextBooking === null)
        <p class="text-dim" style="font-size:13px; line-height:1.7;">
          Nothing booked. Browse the tutors to find a slot that suits you.
        </p>
        <a href="{{ route('tutors.index') }}" class="btn btn-ghost btn-sm mt-16">Find a tutor</a>
      @else
        @php($slot = $nextBooking->availability)
        @php($teaching = $nextBooking->tutor_id === $user->id)
        <div class="next-when">{{ $slot->starts_at->format('D j M') }}</div>
        <div class="mono" style="font-size:13px; margin-top:4px;">
          {{ $slot->starts_at->format('g:i a') }} &ndash; {{ $slot->ends_at->format('g:i a') }}
        </div>
        <p class="text-dim mt-16" style="font-size:13px; line-height:1.7;">
          @if ($teaching)
            Teaching {{ $nextBooking->student?->name ?? 'a student' }}
          @else
            With {{ $nextBooking->tutor?->name ?? 'your tutor' }}
          @endif
          &middot; {{ $nextBooking->mode_label }}
        </p>
        <span class="badge mt-8 {{ $nextBooking->isApproved() ? 'badge-live badge-dot' : '' }}">
          {{ $nextBooking->isApproved() ? 'Confirmed' : 'Waiting for the tutor' }}
        </span>
      @endif
    </div>

  </div>
@endif

<div class="grid grid-12 gap-20 dash-grid">

  {{-- Recently added tutorials --}}
  <div class="card" style="grid-column:span 7;">
    <div class="flex justify-between items-center mb-24">
      <h3 class="display-3">Recently added</h3>
      <a href="{{ route('tutorials.index') }}" class="btn-text mono" style="font-size:11.5px;">View all &rarr;</a>
    </div>

    @if ($recent->isEmpty())
      <p class="text-dim" style="font-size:13.5px;">
        The library is empty. Tutorials can be imported from the Diabolo
        Classroom channel with <span class="mono">php artisan tutorials:import</span>.
      </p>
    @else
      <div class="rowlist">
        @foreach ($recent as $tutorial)
          <a href="{{ route('tutorials.show', $tutorial) }}">
            <div class="thumb" @if ($tutorial->thumbnail_url) style="background-image:url('{{ $tutorial->thumbnail_url }}');" @endif>
              @unless ($tutorial->thumbnail_url)
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9"/><path d="M10 9l6 3-6 3z"/></svg>
              @endunless
            </div>
            <div style="flex:1; min-width:0;">
              <div style="font-size:14px; font-weight:500; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $tutorial->title }}</div>
              <div class="text-faint mono" style="font-size:11px; margin-top:4px;">
                {{ $tutorial->skill_level_label }}@if ($tutorial->duration) &middot; {{ $tutorial->duration }}@endif
              </div>
            </div>
            <span class="badge">{{ $tutorial->created_at?->format('d M') ?? 'new' }}</span>
          </a>
        @endforeach
      </div>
    @endif
  </div>

  {{-- The panel that depends on who is signed in --}}
  <div class="card" style="grid-column:span 5;">

    @if ($viewRole === 'admin')
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">Awaiting your review</h3>
        <a href="{{ route('admin.panel') }}" class="btn-text mono" style="font-size:11.5px;">Panel &rarr;</a>
      </div>

      @php($queue = $reviewQueue)
      @if ($queue['applications']->isEmpty() && $queue['requests']->isEmpty())
        <p class="text-dim" style="font-size:13.5px;">
          Nothing is waiting. Tutor applications and change requests appear
          here as they are submitted.
        </p>
      @else
        <div class="rowlist">
          @foreach ($queue['applications'] as $application)
            <div>
              <span class="badge">Tutor</span>
              <div style="flex:1; min-width:0; font-size:13px;">
                {{ $application->applicant?->name ?? 'Unknown applicant' }}
                <div class="text-faint mono" style="font-size:11px; margin-top:3px;">
                  applied {{ $application->created_at?->diffForHumans() }}
                </div>
              </div>
            </div>
          @endforeach
          @foreach ($queue['requests'] as $changeRequest)
            <div>
              <span class="badge">{{ $changeRequest->action_label }}</span>
              <div style="flex:1; min-width:0; font-size:13px;">
                <span style="display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $changeRequest->subject_title }}</span>
                <div class="text-faint mono" style="font-size:11px; margin-top:3px;">
                  {{ $changeRequest->requester?->name ?? 'Unknown tutor' }} &middot; {{ $changeRequest->created_at?->diffForHumans() }}
                </div>
              </div>
            </div>
          @endforeach
        </div>
        <a href="{{ route('admin.panel') }}" class="btn btn-ghost btn-block mt-24">Review everything</a>
      @endif

    @elseif ($viewRole === 'tutor')
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">Your requests</h3>
        @unless ($previewing)
          <a href="{{ route('requests.index') }}" class="btn-text mono" style="font-size:11.5px;">All &rarr;</a>
        @endunless
      </div>

      @if ($myRequests->isEmpty())
        <p class="text-dim" style="font-size:13.5px;">
          No requests yet. Additions, edits and removals proposed here are
          applied to the library once an administrator approves them.
        </p>
        @include('partials._action', ['href' => route('requests.create'), 'label' => 'Propose a tutorial', 'class' => 'btn btn-ghost btn-block mt-24'])
      @else
        <div class="rowlist">
          @foreach ($myRequests as $changeRequest)
            <div>
              <span class="badge" @if ($changeRequest->status === 'rejected') style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ ucfirst($changeRequest->status) }}
              </span>
              <div style="flex:1; min-width:0; font-size:13px;">
                <span style="display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $changeRequest->subject_title }}</span>
                <div class="text-faint mono" style="font-size:11px; margin-top:3px;">
                  {{ $changeRequest->action_label }} &middot; {{ $changeRequest->created_at?->diffForHumans() }}
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @endif

    @else
      <div class="flex justify-between items-center mb-24">
        <h3 class="display-3">Teach on DiaHub</h3>
        @if ($myApplication?->isPending())
          <span class="badge badge-live badge-dot">In review</span>
        @endif
      </div>

      @if ($myApplication === null)
        <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
          Tutors may propose tutorials for the library and, once the
          scheduling module is ready, offer lessons. Evidence of teaching
          experience is reviewed by an administrator before the role is
          granted.
        </p>
        @include('partials._action', ['href' => route('tutor-application.create'), 'label' => 'Apply for tutor access', 'class' => 'btn btn-primary btn-block mt-24'])
      @elseif ($myApplication->isPending())
        <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
          Your application was sent {{ $myApplication->created_at?->diffForHumans() }}
          and is with an administrator. Your account works as usual meanwhile.
        </p>
        @include('partials._action', ['href' => route('tutor-application.show'), 'label' => 'View application', 'class' => 'btn btn-ghost btn-block mt-24'])
      @else
        <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
          Your application was declined{{ $myApplication->reviewed_at ? ' on '.$myApplication->reviewed_at->format('d M Y') : '' }}.
          @if ($myApplication->review_note)
            The reviewer wrote: &ldquo;{{ $myApplication->review_note }}&rdquo;
          @endif
          A new application may be submitted with stronger evidence.
        </p>
        @include('partials._action', ['href' => route('tutor-application.create'), 'label' => 'Apply again', 'class' => 'btn btn-ghost btn-block mt-24'])
      @endif
    @endif

  </div>

  {{-- Most watched --}}
  <div class="card" style="grid-column:span 5;">
    <div class="flex justify-between items-center mb-24">
      <h3 class="display-3">Most watched</h3>
      <a href="{{ route('tutorials.index') }}" class="btn-text mono" style="font-size:11.5px;">Library &rarr;</a>
    </div>

    @if ($mostWatched->isEmpty())
      <p class="text-dim" style="font-size:13.5px; line-height:1.7;">
        No tutorial has been opened yet. A view is counted each time a
        tutorial's watch page is loaded, so this list fills as the library
        is used.
      </p>
    @else
      <div class="rowlist">
        @foreach ($mostWatched as $tutorial)
          <a href="{{ route('tutorials.show', $tutorial) }}">
            <span class="text-faint mono" style="font-size:12px; width:18px;">{{ $loop->iteration }}</span>
            <div style="flex:1; min-width:0; font-size:13px;">
              <span style="display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $tutorial->title }}</span>
              <div class="text-faint mono" style="font-size:11px; margin-top:3px;">{{ $tutorial->skill_level_label }}</div>
            </div>
            <span class="badge">{{ number_format($tutorial->views) }}</span>
          </a>
        @endforeach
      </div>
    @endif
  </div>

  {{-- Roadmap. --}}
  @if (count($plannedModules) > 0)
  <div class="card" style="grid-column:span 7;">
    <div class="flex justify-between items-center mb-24">
      <h3 class="display-3">In development</h3>
      <span class="badge">{{ count($plannedModules) }} modules</span>
    </div>
    <p class="text-dim mb-16" style="font-size:13px; line-height:1.7;">
      These modules are designed but not yet built, so no progress,
      booking or leaderboard figures are shown anywhere on this dashboard.
    </p>
    <div class="roadmap">
      @foreach ($plannedModules as $module)
        <div>
          @include('home._icon', ['icon' => $module['icon'], 'stroke' => 1.5])
          <h4>{{ $module['name'] }}</h4>
          <p>{{ $module['blurb'] }}</p>
        </div>
      @endforeach
    </div>
  </div>
  @endif

</div>

@endsection
