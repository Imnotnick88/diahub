@extends('layouts.app')

@section('title', 'Manage users — DiaHub')
@section('topbar-eyebrow', 'ADMIN PANEL')
@section('topbar-title', 'Manage users')

@push('styles')
<style>
  .filters{ display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
  .filters input[type="search"]{ flex:1; min-width:220px; }
  .filters select, .filters input[type="search"]{
    padding:9px 13px; font-size:13px; border-radius:var(--radius-s);
    border:1px solid var(--line); background:var(--black-soft); color:var(--white);
  }

  .user-row{
    display:grid; grid-template-columns:minmax(0,2.2fr) minmax(0,1fr) minmax(0,2.4fr);
    gap:16px; align-items:center; padding:14px 16px;
    border:1px solid var(--line); border-radius:var(--radius-m);
  }
  .user-row + .user-row{ margin-top:8px; }
  .user-row.is-suspended{ border-style:dashed; }
  .user-row.is-suspended .who, .user-row.is-suspended .meta{ opacity:.75; }
  .user-row.is-me{ border-color:var(--line-strong); }
  .who{ display:flex; align-items:center; gap:12px; min-width:0; }
  .who .name{ font-size:13.5px; font-weight:500; }
  .who .mail{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .meta{ font-size:12px; line-height:1.6; }
  .meta .since{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); }
  .actions{ display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; align-items:center; }
  .actions form{ margin:0; display:flex; gap:6px; align-items:center; }
  .actions select{
    padding:7px 10px; font-size:12px; border-radius:var(--radius-s);
    border:1px solid var(--line); background:var(--black-soft); color:var(--white);
  }
  /* Accounts to review. */
  .review-card.has-items{ border-color:rgba(255,107,87,.35); }
  .review-row{ padding:14px 16px; border:1px solid var(--line); border-radius:var(--radius-m);
                border-left:3px solid var(--danger); }
  .review-head{ display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; }
  .risk{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.05em; text-transform:uppercase;
         padding:4px 9px; border-radius:999px; border:1px solid rgba(255,107,87,.45); color:var(--danger); }
  .review-signals{ margin:12px 0 0; padding:0; list-style:none; font-size:12.5px; line-height:1.7; }
  .review-signals li{ display:flex; gap:10px; }
  .review-signals .pts{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); min-width:26px; }
  .review-row .suspend-form{ width:min(520px, 86vw); }

  /* Suspending: the reason box opens in place under its button. */
  .suspend-box{ position:relative; }
  .suspend-box summary{ list-style:none; cursor:pointer; }
  .suspend-box summary::-webkit-details-marker{ display:none; }
  .suspend-box[open] summary{ border-color:var(--white-faint); }
  .suspend-form{
    position:absolute; right:0; top:calc(100% + 8px); z-index:5; width:min(360px, 80vw);
    display:flex !important; gap:8px; padding:12px; background:var(--black-card);
    border:1px solid var(--line-strong); border-radius:var(--radius-m);
    box-shadow:0 10px 30px rgba(0,0,0,.35);
  }
  .suspend-form input[type="text"]{
    flex:1; min-width:0; padding:8px 11px; font-size:12.5px; border-radius:var(--radius-s);
    border:1px solid var(--line); background:var(--black-soft); color:var(--white);
  }

  /* The reason, shown across the foot of a suspended account's row. */
  .suspend-note{
    grid-column:1 / -1; display:flex; gap:12px; align-items:baseline;
    padding:10px 12px; border-radius:var(--radius-s);
    background:rgba(255,107,87,.07); border:1px solid rgba(255,107,87,.25);
    font-size:12.5px; line-height:1.6;
  }
  .suspend-note .k{
    font-family:var(--font-mono); font-size:10px; letter-spacing:.06em; text-transform:uppercase;
    color:var(--danger); flex-shrink:0;
  }
  .suspend-note .by{ color:var(--white-faint); font-size:11.5px; }

  .btn-danger-text{ color:var(--danger); border-color:rgba(255,107,87,.4); }
  .badge-suspended{ color:var(--danger); border-color:rgba(255,107,87,.4); }

  .pager{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:20px; flex-wrap:wrap; }

  @media(max-width:900px){
    .user-row{ grid-template-columns:1fr; }
    .actions{ justify-content:flex-start; }
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Admin Panel</div>
    <h1 class="display-2 mt-12">Manage users</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Find any account, change its role, suspend it or delete it. Your own
      account is shown but cannot be changed here.
    </p>
  </div>
  <div class="flex gap-10" style="flex-wrap:wrap;">
    <a href="{{ route('admin.panel') }}" class="btn btn-ghost">Back to Admin Panel</a>
  </div>
</div>

<div class="grid grid-4 mb-24">
  <div class="card stat-card">
    <div class="num">{{ number_format($counts['all']) }}</div>
    <div class="label">Accounts</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ number_format($counts['tutor']) }}</div>
    <div class="label">Tutors</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ number_format($counts['admin']) }}</div>
    <div class="label">Administrators</div>
  </div>
  <div class="card stat-card">
    <div class="num">{{ number_format($counts['suspended']) }}</div>
    <div class="label">Suspended</div>
  </div>
</div>

{{-- Accounts to review: found automatically, decided by an admin. --}}
<div class="card mb-24 review-card {{ $review->isEmpty() ? '' : 'has-items' }}" id="review">
  <div class="flex items-center justify-between gap-10" style="flex-wrap:wrap;">
    <div>
      <div class="eyebrow">Accounts to review</div>
      <p class="text-dim mt-8" style="font-size:12.5px; line-height:1.6; max-width:640px;">
        Accounts with {{ \App\Support\SuspicionScanner::REVIEW_AT }} or more
        suspicious things, such as rejected submissions, impossible record
        claims or repeated booking cancellations. AI chats are private and
        never checked. Nobody is suspended without you: look at what each
        account did, then suspend it or mark it as fine.
      </p>
    </div>
    <span class="badge {{ $review->isEmpty() ? '' : 'badge-suspended' }}">{{ $review->count() }} to review</span>
  </div>

  @if ($review->isEmpty())
    <p class="text-faint mt-16" style="font-size:12.5px;">Nothing to review right now.</p>
  @else
    @foreach ($review as $entry)
      @php($flagged = $entry['user'])

      <div class="review-row mt-16">
        <div class="review-head">
          <div class="who">
            @include('partials._user-avatar', ['user' => $flagged, 'size' => ''])
            <div style="min-width:0;">
              <div class="name">{{ $flagged->name }}</div>
              <div class="mail">{{ $flagged->email }} &middot; {{ $flagged->role_label }}</div>
            </div>
          </div>

          <div class="flex items-center gap-10" style="flex-wrap:wrap;">
            <span class="risk">{{ $entry['total'] }} suspicious {{ $entry['total'] === 1 ? 'thing' : 'things' }}</span>

            <details class="suspend-box" @if (old('suspend_for') == $flagged->id) open @endif>
              <summary class="btn btn-ghost btn-sm">Suspend</summary>
              <form method="POST" action="{{ route('admin.users.suspend', $flagged) }}" class="suspend-form">
                @csrf
                <input type="hidden" name="suspend_for" value="{{ $flagged->id }}">
                <input type="text" name="reason" maxlength="500" required minlength="5"
                       aria-label="Reason for suspending {{ $flagged->name }}"
                       value="{{ old('suspend_for') == $flagged->id ? old('reason') : \App\Support\SuspicionScanner::suggestedReason($entry) }}">
                <button type="submit" class="btn btn-primary btn-sm">Confirm suspend</button>
              </form>
            </details>

            <form method="POST" action="{{ route('admin.users.clear', $flagged) }}" style="margin:0;">
              @csrf
              <button type="submit" class="btn btn-ghost btn-sm">Looks fine</button>
            </form>
          </div>
        </div>

        <ul class="review-signals">
          @foreach ($entry['signals'] as $signal)
            <li><span class="pts">&times;{{ $signal['count'] }}</span> {{ $signal['text'] }}</li>
          @endforeach
        </ul>
      </div>
    @endforeach
  @endif
</div>

<div class="card mb-24">
  <form method="GET" action="{{ route('admin.users.index') }}" class="filters">
    <input type="search" name="q" value="{{ $search }}" placeholder="Search by name or email" aria-label="Search by name or email">

    <select name="role" aria-label="Role">
      <option value="all">All roles</option>
      @foreach (\App\Models\User::ROLES as $role)
        <option value="{{ $role }}" @selected($activeRole === $role)>{{ \App\Models\User::labelFor($role) }}</option>
      @endforeach
    </select>

    <select name="status" aria-label="Status">
      <option value="all" @selected($activeStatus === 'all')>Any status</option>
      <option value="active" @selected($activeStatus === 'active')>Active</option>
      <option value="suspended" @selected($activeStatus === 'suspended')>Suspended</option>
    </select>

    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    @if ($search !== '' || $activeRole !== 'all' || $activeStatus !== 'all')
      <a href="{{ route('admin.users.index') }}" class="btn btn-text btn-sm">Clear</a>
    @endif
  </form>
</div>

@if ($users->isEmpty())
  <div class="empty-state">
    <p class="text-dim" style="font-size:13px;">No accounts match those filters.</p>
  </div>
@else
  @foreach ($users as $user)
    @php($isMe = auth()->id() === $user->id)

    <div class="user-row {{ $user->isSuspended() ? 'is-suspended' : '' }} {{ $isMe ? 'is-me' : '' }}">
      <div class="who">
        @include('partials._user-avatar', ['user' => $user, 'size' => ''])
        <div style="min-width:0;">
          <div class="name">
            {{ $user->name }}
            @if ($isMe) <span class="badge" style="margin-left:6px;">You</span> @endif
          </div>
          <div class="mail">{{ $user->email }}</div>
        </div>
      </div>

      <div class="meta">
        <span class="badge">{{ $user->role_label }}</span>
        @if ($user->isSuspended())
          <span class="badge badge-suspended">Suspended</span>
        @endif
        <div class="since mt-8">
          Joined {{ $user->created_at?->format('j M Y') ?? '—' }}
          @if ($user->isSuspended()) &middot; suspended {{ $user->suspended_at->format('j M Y') }} @endif
        </div>
      </div>

      <div class="actions">
        @if ($isMe)
          <span class="text-faint" style="font-size:12px;">Change your own details on <a href="{{ route('profile.edit') }}">My profile</a>.</span>
        @else
          <form method="POST" action="{{ route('admin.users.role', $user) }}">
            @csrf
            @method('PUT')
            <select name="role" aria-label="Role for {{ $user->name }}">
              @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected($user->role === $role)>{{ \App\Models\User::labelFor($role) }}</option>
              @endforeach
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Save role</button>
          </form>

          @if ($user->isSuspended())
            <form method="POST" action="{{ route('admin.users.reactivate', $user) }}">
              @csrf
              <button type="submit" class="btn btn-ghost btn-sm">Reactivate</button>
            </form>
          @else
            {{-- The reason is asked for in place, opened by the Suspend button. --}}
            <details class="suspend-box" @if (old('suspend_for') == $user->id) open @endif>
              <summary class="btn btn-ghost btn-sm">Suspend</summary>
              <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="suspend-form">
                @csrf
                <input type="hidden" name="suspend_for" value="{{ $user->id }}">
                <input type="text" name="reason" maxlength="500" required minlength="5"
                       placeholder="Reason, e.g. fake leaderboard records"
                       aria-label="Reason for suspending {{ $user->name }}"
                       value="{{ old('suspend_for') == $user->id ? old('reason') : '' }}">
                <button type="submit" class="btn btn-primary btn-sm">Confirm suspend</button>
              </form>
            </details>
          @endif

          <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                onsubmit="return confirm('Delete {{ addslashes($user->name) }} for good? Their profile, records, bookings, chats and saved designs are deleted too. This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-ghost btn-sm btn-danger-text">Delete</button>
          </form>
        @endif
      </div>

      {{-- Why it was suspended, by whom and when. --}}
      @if ($user->isSuspended())
        <div class="suspend-note">
          <span class="k">Suspended</span>
          <span>
            {{ $user->suspension_reason ?: 'No reason was recorded.' }}
            <span class="by">
              &mdash; {{ $user->suspender?->name ?? 'an administrator' }},
              {{ $user->suspended_at->format('j M Y, g:i a') }}
            </span>
          </span>
        </div>
      @endif
    </div>
  @endforeach

  @if ($users->hasPages())
    <div class="pager">
      <span class="text-faint mono" style="font-size:11px;">
        Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }}
      </span>
      <div class="flex gap-10">
        @if ($users->onFirstPage())
          <span class="btn btn-ghost btn-sm is-inert">Previous</span>
        @else
          <a href="{{ $users->previousPageUrl() }}" class="btn btn-ghost btn-sm">Previous</a>
        @endif

        @if ($users->hasMorePages())
          <a href="{{ $users->nextPageUrl() }}" class="btn btn-ghost btn-sm">Next</a>
        @else
          <span class="btn btn-ghost btn-sm is-inert">Next</span>
        @endif
      </div>
    </div>
  @endif
@endif

@endsection
