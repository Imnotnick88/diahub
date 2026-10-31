@extends('layouts.app')

@section('title', 'Admin Panel — DiaHub')
@section('topbar-eyebrow', 'ADMIN PANEL')
@section('topbar-title', 'Admin Panel')

@push('styles')
<style>
  .req-card{ border-left:2px solid var(--line-strong); }
  .req-card.is-create{ border-left-color:var(--success); }
  .req-card.is-update{ border-left-color:var(--silver-2); }
  .req-card.is-delete{ border-left-color:var(--danger); }
  .diff-row{ display:grid; grid-template-columns:120px 1fr; gap:10px; padding:8px 0; border-top:1px solid var(--line); font-size:13px; }
  .diff-row .k{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); text-transform:uppercase; letter-spacing:.06em; padding-top:3px; }
  .diff-from{ color:var(--white-faint); text-decoration:line-through; }
  .diff-to{ color:var(--white); }
  @media(max-width:700px){ .diff-row{ grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Moderation</div>
    <h1 class="display-2 mt-12">Admin Panel</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      User accounts, tutor applications, Diabololist submissions and
      tutorial change requests. Nothing is published until it is approved
      here.
    </p>
  </div>
  <div class="flex gap-10" style="flex-wrap:wrap;">
    <a href="{{ route('admin.users.index') }}" class="btn btn-primary">Manage users</a>
    <a href="{{ route('tutorials.index') }}" class="btn btn-ghost">Tutorial Hub</a>
  </div>
</div>

<div class="grid grid-4 mb-40">
  <div class="card stat-card">
    <div class="num">{{ $pendingApplications->count() }}</div>
    <div class="label">Tutor applications</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ $pendingProfiles->count() }}</div>
    <div class="label">Diabololist profiles</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ $pendingRecords->count() }}</div>
    <div class="label">Leaderboard records</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ $pending->count() }}</div>
    <div class="label">Tutorial requests</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ number_format($tutorialCount) }}</div>
    <div class="label">Tutorials in library</div>
  </div>
  <a href="{{ route('admin.users.index') }}" class="card stat-card" style="color:inherit; text-decoration:none;">
    <div class="num">{{ number_format($userCount) }}</div>
    <div class="label">User accounts &rarr;</div>
  </a>
  <a href="{{ route('admin.users.index') }}#review" class="card stat-card" style="color:inherit; text-decoration:none; {{ $reviewCount > 0 ? 'border-color:rgba(255,107,87,.45);' : '' }}">
    <div class="num" @if ($reviewCount > 0) style="color:var(--danger);" @endif>{{ $reviewCount }}</div>
    <div class="label">Accounts to review &rarr;</div>
  </a>
</div>

{{-- Tutor applications --}}
<div class="eyebrow mb-16">Tutor applications</div>

@forelse ($pendingApplications as $application)
  <div class="card req-card is-create mb-20">

    <div class="mb-16">
      <span class="badge mb-8" style="display:inline-block;">Tutor access</span>
      <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
        {{ $application->applicant?->name ?? 'Unknown applicant' }}
      </h3>
      <div class="text-faint mono" style="font-size:11px;">
        {{ $application->applicant?->email }}
        &middot; applied {{ $application->created_at?->diffForHumans() }}
      </div>
    </div>

    @if ($application->organisation)
      <div class="diff-row">
        <div class="k">Organisation</div>
        <div class="diff-to">{{ $application->organisation }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Experience</div>
      <div class="diff-to" style="line-height:1.7;">{{ $application->statement }}</div>
    </div>

    <div class="diff-row">
      <div class="k">Evidence</div>
      <div>
        <a href="{{ route('tutor-application.evidence', $application) }}"
           class="btn btn-ghost btn-sm" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
          {{ Str::limit($application->evidence_name, 40) }}
        </a>
        <span class="text-faint mono" style="font-size:11px; margin-left:8px;">{{ $application->evidence_size_label }}</span>
      </div>
    </div>

    <form method="POST" action="{{ route('admin.panel.applications.approve', $application) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="app-note-{{ $application->id }}">Note to the applicant <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="app-note-{{ $application->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: certificate verified.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Grant tutor access</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.applications.reject', $application) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No tutor applications awaiting review.
  </div>
@endforelse

@if ($reviewedApplications->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Applicant</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedApplications as $application)
          <tr>
            <td style="font-weight:500;">{{ $application->applicant?->name ?? '—' }}</td>
            <td>
              <span class="badge" @if ($application->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $application->wasRejected() ? 'Declined' : 'Approved' }}
              </span>
            </td>
            <td class="text-dim">{{ $application->reviewer?->name ?? '—' }}</td>
            <td class="mono text-faint">{{ $application->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

{{-- Leaderboard records (Table 3.4) --}}
<div class="eyebrow mb-16">Leaderboard records</div>

@forelse ($pendingRecords as $record)
  <div class="card req-card is-create mb-20">

    <div class="flex items-center gap-14 mb-16" style="flex-wrap:wrap;">
      @if ($record->video_url)
        <a href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer"
           style="display:block; width:132px; height:74px; border-radius:6px; overflow:hidden;
                  border:1px solid var(--line); background:var(--black-soft); flex:none;"
           aria-label="Watch the video of this record">
          @if ($record->thumbnail_url)
            <img src="{{ $record->thumbnail_url }}" alt="" loading="lazy"
                 style="width:100%; height:100%; object-fit:cover; display:block;">
          @endif
        </a>
      @endif

      <div style="flex:1; min-width:220px;">
        <h3 style="font-size:17px; font-weight:600; margin:0 0 4px;">{{ $record->trick }}</h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $record->user?->name ?? 'Unknown member' }}
          &middot; logged {{ $record->created_at?->diffForHumans() }}
        </div>
      </div>

      <div class="mono" style="font-size:21px; white-space:nowrap;">
        {{ number_format($record->catches) }}
        <span class="text-faint" style="font-size:11px;">catches</span>
      </div>
    </div>

    <div class="diff-row">
      <div class="k">Achieved</div>
      <div class="diff-to">{{ $record->achieved_on->format('j F Y') }}</div>
    </div>

    <div class="diff-row">
      <div class="k">Video</div>
      <div class="diff-to">
        <a href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer">{{ $record->video_url }}</a>
      </div>
    </div>

    @if ($record->note)
      <div class="diff-row">
        <div class="k">Their note</div>
        <div class="diff-to" style="line-height:1.7;">{{ $record->note }}</div>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.panel.records.approve', $record) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="record-note-{{ $record->id }}">Note to the member <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="record-note-{{ $record->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: counted 184 in the clip.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Add to leaderboard</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.records.reject', $record) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No leaderboard records awaiting review.
  </div>
@endforelse

@if ($reviewedRecords->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Trick</th><th>Catches</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedRecords as $record)
          <tr>
            <td style="font-weight:500;">{{ $record->trick }}</td>
            <td class="mono">{{ number_format($record->catches) }}</td>
            <td>
              <span class="badge" @if ($record->isRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $record->isRejected() ? 'Declined' : 'On the board' }}
              </span>
            </td>
            <td class="text-dim">{{ $record->reviewer?->name ?? '—' }}</td>
            <td class="text-faint mono" style="font-size:11px;">{{ $record->reviewed_at?->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

{{-- Diabololist submissions (FR29/FR30) --}}
<div class="eyebrow mb-16">Diabololist profiles</div>

@forelse ($pendingProfiles as $profile)
  <div class="card req-card is-create mb-20">

    <div class="flex items-center gap-14 mb-16" style="flex-wrap:wrap;">
      @include('diabolo-profiles._avatar', ['profile' => $profile, 'size' => 'avatar-lg'])
      <div style="flex:1; min-width:220px;">
        <span class="badge mb-8" style="display:inline-block;">Directory listing</span>
        <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
          <a href="{{ route('diabololist.show', $profile) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $profile->display_name }}</a>
        </h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $profile->owner?->email ?? 'Unknown account' }}
          &middot; {{ $profile->place }}
          &middot; {{ $profile->skill_level_label }}
          &middot; submitted {{ $profile->created_at?->diffForHumans() }}
        </div>
      </div>
    </div>

    @if ($profile->headline)
      <div class="diff-row">
        <div class="k">Specialty</div>
        <div class="diff-to">{{ $profile->headline }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Career</div>
      <div class="diff-to" style="line-height:1.7;">{{ Str::limit($profile->career_history, 400) }}</div>
    </div>

    @if ($profile->achievements)
      <div class="diff-row">
        <div class="k">Achievements</div>
        <div class="diff-to" style="line-height:1.7;">{{ Str::limit($profile->achievements, 300) }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Contact</div>
      <div class="diff-to">
        {{ $profile->has_contact_details ? 'Supplied, shown to signed-in accounts only' : 'None supplied' }}
      </div>
    </div>

    <form method="POST" action="{{ route('admin.panel.profiles.approve', $profile) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="profile-note-{{ $profile->id }}">Note to the member <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="profile-note-{{ $profile->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: looks good, published.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Publish to directory</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.profiles.reject', $profile) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No Diabololist profiles awaiting review.
  </div>
@endforelse

@if ($reviewedProfiles->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Performer</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedProfiles as $profile)
          <tr>
            <td style="font-weight:500;">{{ $profile->display_name }}</td>
            <td>
              <span class="badge" @if ($profile->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $profile->wasRejected() ? 'Declined' : 'Published' }}
              </span>
            </td>
            <td class="text-dim">{{ $profile->reviewer?->name ?? '—' }}</td>
            <td class="mono text-faint">{{ $profile->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

{{-- Tutorial change requests --}}
<div class="eyebrow mb-16">Tutorial requests awaiting review</div>

@forelse ($pending as $changeRequest)
  <div class="card req-card is-{{ $changeRequest->type }} mb-20">

    <div class="flex justify-between items-center mb-16" style="flex-wrap:wrap; gap:12px;">
      <div>
        <span class="badge mb-8" style="display:inline-block;">{{ $changeRequest->action_label }}</span>
        <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
          @if ($changeRequest->tutorial)
            <a href="{{ route('tutorials.show', $changeRequest->tutorial) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $changeRequest->subject_title }}</a>
          @else
            {{ $changeRequest->subject_title }}
          @endif
        </h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $changeRequest->requester?->name ?? 'Unknown tutor' }}
          &middot; {{ $changeRequest->created_at?->diffForHumans() }}
        </div>

        @if (filled($changeRequest->payload['video_url'] ?? null))
          <a href="{{ $changeRequest->payload['video_url'] }}" target="_blank" rel="noopener"
             class="text-faint mono" style="font-size:11px; display:inline-block; margin-top:6px; text-decoration:underline;">
            Watch on YouTube &nearr;
          </a>
        @endif
      </div>
    </div>

    @if ($changeRequest->reason)
      <p class="text-dim" style="font-size:13.5px; border-left:2px solid var(--line); padding-left:14px; margin:0 0 18px;">
        &ldquo;{{ $changeRequest->reason }}&rdquo;
      </p>
    @endif

    @if ($changeRequest->type === 'delete')
      <p class="text-dim" style="font-size:13.5px;">
        Approving this removes the tutorial from the library permanently.
      </p>
    @elseif ($changeRequest->type === 'create')
      <div style="border-top:1px solid var(--line); padding-top:6px;">
        @foreach ($changeRequest->applicablePayload() as $field => $value)
          @if (filled($value))
            <div class="diff-row">
              <div class="k">{{ str_replace('_', ' ', $field) }}</div>
              <div class="diff-to">{{ $value }}</div>
            </div>
          @endif
        @endforeach
      </div>
    @else
      @php($differences = $changeRequest->differences())
      @if ($differences === [])
        <p class="text-faint" style="font-size:13px;">This request would not change anything.</p>
      @else
        <div style="border-top:1px solid var(--line); padding-top:6px;">
          @foreach ($differences as $difference)
            <div class="diff-row">
              <div class="k">{{ str_replace('_', ' ', $difference['field']) }}</div>
              <div>
                <span class="diff-from">{{ $difference['from'] ?: '(empty)' }}</span>
                <span class="text-faint mono" style="margin:0 8px;">&rarr;</span>
                <span class="diff-to">{{ $difference['to'] ?: '(empty)' }}</span>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    @endif

    <form method="POST" action="{{ route('admin.panel.approve', $changeRequest) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="note-{{ $changeRequest->id }}">Note to the tutor <span class="text-faint">(required when rejecting)</span></label>
        <input type="text" id="note-{{ $changeRequest->id }}" name="review_note" maxlength="500"
               value="{{ old('review_note') }}"
               placeholder="Optional when approving, for example: thanks, level corrected to advanced.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm"
                onsubmit="return true;">Approve</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.reject', $changeRequest) }}">Reject</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim" style="text-align:center; padding:44px;">
    Nothing awaiting review. Requests from tutors appear here.
  </div>
@endforelse

{{-- History --}}
@if ($reviewed->isNotEmpty())
  <div class="card mt-40">
    <div class="eyebrow">History</div>
    <h3 class="display-3 mt-12 mb-8">Recently reviewed</h3>
    <table class="mt-20">
      <thead>
        <tr><th>Action</th><th>Tutorial</th><th>Tutor</th><th>Decision</th><th>Reviewed</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewed as $changeRequest)
          <tr>
            <td>{{ $changeRequest->action_label }}</td>
            <td style="font-weight:500;">{{ $changeRequest->subject_title }}</td>
            <td class="text-dim">{{ $changeRequest->requester?->name ?? '—' }}</td>
            <td>
              <span class="badge" @if ($changeRequest->status === 'rejected') style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ ucfirst($changeRequest->status) }}
              </span>
            </td>
            <td class="mono text-faint">{{ $changeRequest->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@endsection
