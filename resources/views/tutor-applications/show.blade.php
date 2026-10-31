@extends('layouts.app')

@section('title', 'Your tutor application — DiaHub')
@section('topbar-eyebrow', 'TUTOR VERIFICATION')
@section('topbar-title', 'Become a tutor')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Verification</div>
    <h1 class="display-2 mt-12">Your application</h1>
  </div>
  <a href="{{ route('tutorials.index') }}" class="btn btn-ghost">Back to the hub</a>
</div>

<div class="card" style="max-width:660px;">

  <div class="flex items-center gap-10 mb-20" style="flex-wrap:wrap;">
    @if ($application->isPending())
      <span class="badge">Awaiting review</span>
      <span class="text-dim" style="font-size:13.5px;">Sent {{ $application->created_at?->diffForHumans() }}</span>
    @elseif ($application->status === 'approved')
      <span class="badge badge-live badge-dot">Approved</span>
      <span class="text-dim" style="font-size:13.5px;">
        Reviewed {{ $application->reviewed_at?->diffForHumans() }}
      </span>
    @else
      <span class="badge" style="color:var(--danger); border-color:rgba(255,107,87,.4);">Declined</span>
      <span class="text-dim" style="font-size:13.5px;">
        Reviewed {{ $application->reviewed_at?->diffForHumans() }}
      </span>
    @endif
  </div>

  @if ($application->review_note)
    <p class="text-dim" style="font-size:13.5px; border-left:2px solid var(--line); padding-left:14px; margin:0 0 20px;">
      {{ $application->review_note }}
    </p>
  @endif

  @if ($application->organisation)
    <div class="field" style="margin-bottom:14px;">
      <label>Club or organisation</label>
      <div class="text-dim" style="font-size:14px;">{{ $application->organisation }}</div>
    </div>
  @endif

  <div class="field" style="margin-bottom:14px;">
    <label>Your statement</label>
    <div class="text-dim" style="font-size:14px; line-height:1.7;">{{ $application->statement }}</div>
  </div>

  <div class="field">
    <label>Evidence attached</label>
    <a href="{{ route('tutor-application.evidence', $application) }}" class="text-dim" style="font-size:13.5px; text-decoration:underline;">
      {{ $application->evidence_name }}
    </a>
    <span class="text-faint mono" style="font-size:11px;">{{ $application->evidence_size_label }}</span>
  </div>

  @if ($application->status === 'approved')
    <p class="text-dim mt-24" style="font-size:13.5px;">
      Tutor tools are active on your account. You can propose tutorials from the
      <a href="{{ route('tutorials.index') }}" style="text-decoration:underline;">Tutorial Hub</a>.
    </p>
  @elseif ($application->wasRejected())
    <a href="{{ route('tutor-application.create') }}" class="btn btn-ghost mt-24">Apply again</a>
  @endif

</div>

@endsection
