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

  /* One tab per review queue. */
  .admin-tabs{ overflow-x:auto; white-space:nowrap; scrollbar-width:none; }
  .admin-tabs::-webkit-scrollbar{ display:none; }
  .admin-tabs .tab{ display:inline-flex; align-items:center; gap:7px; flex-shrink:0; }
  .admin-tabs .count{
    min-width:20px; height:20px; padding:0 6px; border-radius:10px;
    display:inline-flex; align-items:center; justify-content:center;
    font-family:var(--font-mono); font-size:10.5px;
    background:var(--white); color:var(--black);
  }
  .admin-tabs .count.is-zero{ background:transparent; color:var(--white-faint); border:1px solid var(--line); }
  .pager{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:-4px; flex-wrap:wrap; }
  .is-inert{ opacity:.4; pointer-events:none; }
  .queue-row{ display:grid; grid-template-columns:1fr auto auto; gap:16px; align-items:center;
    padding:14px 0; border-top:1px solid var(--line); }
  .queue-row:first-child{ border-top:none; }
  .queue-row .name{ font-weight:500; }
  @media(max-width:600px){ .queue-row{ grid-template-columns:1fr auto; } .queue-row .wait{ display:none; } }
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

@php
  $queues = [
      'applications' => 'Tutor applications',
      'profiles' => 'Diabololist profiles',
      'records' => 'Leaderboard records',
      'tutorials' => 'Tutorial requests',
  ];
@endphp

{{-- One tab per queue, so a long queue never pushes the others out of reach. --}}
<nav class="tabs admin-tabs mb-32" aria-label="Review queues">
  <a href="{{ route('admin.panel') }}" class="tab {{ $tab === 'overview' ? 'active' : '' }}">Overview</a>
  @foreach ($queues as $key => $label)
    <a href="{{ route('admin.panel', ['tab' => $key]) }}" class="tab {{ $tab === $key ? 'active' : '' }}"
       @if ($tab === $key) aria-current="page" @endif>
      {{ $label }}
      <span class="count {{ $counts[$key] === 0 ? 'is-zero' : '' }}">{{ $counts[$key] }}</span>
    </a>
  @endforeach
</nav>

@if ($tab === 'overview')

  <div class="grid grid-4 mb-40">
    @foreach ($queues as $key => $label)
      <a href="{{ route('admin.panel', ['tab' => $key]) }}" class="card stat-card" style="color:inherit; text-decoration:none;">
        <div class="num">{{ $counts[$key] }}</div>
        <div class="label">{{ $label }} &rarr;</div>
      </a>
    @endforeach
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

  {{-- Every queue in one list, the longest wait first. --}}
  <div class="card">
    <div class="eyebrow">Waiting for review</div>
    <div class="mt-16">
      @foreach (collect($queues)->sortBy(fn ($label, $key) => $oldest[$key] ?? '9999') as $key => $label)
        <div class="queue-row">
          <div>
            <div class="name">{{ $label }}</div>
            <div class="text-faint mono" style="font-size:11px;">
              {{ $counts[$key] === 0 ? 'Nothing waiting' : $counts[$key].' waiting' }}
            </div>
          </div>
          <div class="wait text-dim" style="font-size:13px;">
            @if ($oldest[$key])
              oldest sent {{ \Illuminate\Support\Carbon::parse($oldest[$key])->diffForHumans() }}
            @endif
          </div>
          <a href="{{ route('admin.panel', ['tab' => $key]) }}" class="btn {{ $counts[$key] > 0 ? 'btn-primary' : 'btn-ghost' }} btn-sm">
            {{ $counts[$key] > 0 ? 'Review' : 'Open' }}
          </a>
        </div>
      @endforeach
    </div>
  </div>

@else
  @include('admin.panel._'.$tab)
@endif

@endsection
