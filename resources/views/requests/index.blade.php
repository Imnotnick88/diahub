@extends('layouts.app')

@section('title', 'My requests — DiaHub')
@section('topbar-eyebrow', 'TUTOR')
@section('topbar-title', 'My requests')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Tutor</div>
    <h1 class="display-2 mt-12">My requests</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Additions, changes and removals you have proposed. An administrator
      reviews each one before it reaches the library.
    </p>
  </div>
  <a href="{{ route('requests.create') }}" class="btn btn-primary">
    Propose a tutorial
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
  </a>
</div>

@if ($pendingCount > 0)
  <div class="card mb-32 flex items-center gap-14" style="padding:16px 22px;">
    <span class="badge">{{ $pendingCount }} awaiting review</span>
    <span class="text-dim" style="font-size:13.5px;">
      You can withdraw a request while it is still pending.
    </span>
  </div>
@endif

@forelse ($requests as $changeRequest)
  <div class="card mb-16">
    <div class="flex justify-between items-center" style="flex-wrap:wrap; gap:14px;">
      <div style="min-width:0;">
        <div class="flex items-center gap-10 mb-8" style="flex-wrap:wrap;">
          <span class="badge">{{ $changeRequest->action_label }}</span>
          @if ($changeRequest->status === 'pending')
            <span class="badge">Pending</span>
          @elseif ($changeRequest->status === 'approved')
            <span class="badge badge-live badge-dot">Approved</span>
          @else
            <span class="badge" style="color:var(--danger); border-color:rgba(255,107,87,.4);">Rejected</span>
          @endif
        </div>

        <h3 style="font-size:15.5px; font-weight:600; margin:0 0 5px;">
          @if ($changeRequest->tutorial)
            <a href="{{ route('tutorials.show', $changeRequest->tutorial) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $changeRequest->subject_title }}</a>
          @else
            {{ $changeRequest->subject_title }}
          @endif
        </h3>

        <div class="text-faint mono" style="font-size:11px;">
          Sent {{ $changeRequest->created_at?->diffForHumans() }}
          @if ($changeRequest->reviewed_at)
            &middot; reviewed {{ $changeRequest->reviewed_at->diffForHumans() }}
            @if ($changeRequest->reviewer) by {{ $changeRequest->reviewer->name }} @endif
          @endif
        </div>

        @if ($changeRequest->review_note)
          <p class="text-dim mt-12" style="font-size:13px; border-left:2px solid var(--line); padding-left:12px;">
            {{ $changeRequest->review_note }}
          </p>
        @endif
      </div>

      @if ($changeRequest->isPending())
        <form action="{{ route('requests.withdraw', $changeRequest) }}" method="POST"
              onsubmit="return confirm('Withdraw this request?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-ghost btn-sm">Withdraw</button>
        </form>
      @endif
    </div>
  </div>
@empty
  <div class="card text-dim" style="text-align:center; padding:44px;">
    You have not proposed anything yet.
    <a href="{{ route('requests.create') }}" style="text-decoration:underline;">Propose a tutorial.</a>
  </div>
@endforelse

@endsection
