@extends('layouts.app')

@section('title', 'Tutorial Hub — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Tutorial Hub')

@php
  // How many entries each section shows before the "Show all" control.
  $cardLimit = 6;
  $contributionLimit = 5;
  $manageLimit = 8;
@endphp

@push('styles')
<style>
  /* Collapsed rows and cards. */
  .is-collapsed{ display:none !important; }

  /* Sits below the grid, never pulled up into it. */
  .show-more-bar{ display:flex; justify-content:center; margin:0 0 40px; }
  .show-more-row{ text-align:center; padding-top:18px; }
  [data-expand] svg{ transition:transform .18s ease; }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 02</div>
    <h1 class="display-2 mt-12">Tutorial Hub</h1>
    <p class="text-dim mt-8" style="max-width:520px;">Structured video learning organised by skill level — from your first cavaletti to advanced suicide catches.</p>
  </div>
  <div class="flex items-center gap-14" style="flex-wrap:wrap;">
    <form class="search-pill" method="GET" action="{{ route('tutorials.index') }}" style="min-width:280px;">
      @if ($activeLevel !== 'all')
        <input type="hidden" name="level" value="{{ $activeLevel }}">
      @endif
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search tricks, e.g. &ldquo;grind&rdquo;">
    </form>
    @if (auth()->user()?->displaysAs('admin'))
      <a href="{{ route('tutorials.create') }}" class="btn btn-primary">
        Add tutorial
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
      </a>
    @elseif (auth()->user()?->displaysAs('tutor'))
      {{-- A tutor proposes rather than writes; an administrator approves. --}}
      @include('partials._action', [
        'href' => route('requests.create'),
        'label' => 'Propose a tutorial',
        'class' => 'btn btn-primary',
      ])
    @endif
  </div>
</div>

<div class="tabs mb-32">
  <a class="tab {{ $activeLevel === 'all' ? 'active' : '' }}" href="{{ route('tutorials.index', array_filter(['q' => $search])) }}">All levels</a>
  @foreach ($skillLevels as $level)
    <a class="tab {{ $activeLevel === $level ? 'active' : '' }}" href="{{ route('tutorials.index', array_filter(['level' => $level, 'q' => $search])) }}">{{ ucfirst($level) }}</a>
  @endforeach
  <a class="tab" href="#contributions">Global contributions</a>
</div>

@if (filled($search))
  <div class="flex items-center gap-10 mb-24">
    <span class="badge">{{ $totalCount }} {{ Str::plural('result', $totalCount) }}</span>
    <span class="text-dim" style="font-size:13.5px;">for &ldquo;{{ $search }}&rdquo;</span>
    <a href="{{ route('tutorials.index', array_filter(['level' => $activeLevel === 'all' ? null : $activeLevel])) }}" class="btn-text" style="font-size:13px; text-decoration:underline;">Clear search</a>
  </div>
@endif

{{-- Video footage --}}
<div class="grid grid-3 mb-40" id="featured-grid">

  @forelse ($featured as $tutorial)
    <a class="card card-hover {{ $loop->index >= $cardLimit ? 'is-collapsed' : '' }}"
       @if ($loop->index >= $cardLimit) data-extra @endif
       style="padding:0; overflow:hidden;" href="{{ route('tutorials.show', $tutorial) }}">
      <div style="aspect-ratio:16/10; background:linear-gradient(135deg,#232323,#0e0e0e); position:relative; display:flex; align-items:center; justify-content:center;">
        @if ($tutorial->thumbnail_url)
          <img src="{{ $tutorial->thumbnail_url }}" alt=""
               loading="lazy"
               onerror="this.onerror=null; this.src='https://img.youtube.com/vi/{{ $tutorial->youtube_id }}/mqdefault.jpg';"
               style="position:absolute; inset:0; width:100%; height:100%; object-fit:cover;">
          {{-- Keeps the duration and play button legible over a bright frame. --}}
          <div style="position:absolute; inset:0; background:linear-gradient(180deg, rgba(0,0,0,.05) 40%, rgba(0,0,0,.55));"></div>
        @else
          <div class="spin-ring" style="width:64px;height:64px;"></div>
        @endif
        @if ($tutorial->duration)
          <div style="position:absolute; inset:auto 14px 14px auto; font-family:var(--font-mono); font-size:11px; background:rgba(0,0,0,.72); color:#F7F7F5; padding:4px 8px; border-radius:4px;">{{ $tutorial->duration }}</div>
        @endif
        <div style="position:absolute; width:48px; height:48px; border-radius:50%; background:rgba(255,255,255,.92); display:flex; align-items:center; justify-content:center;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="#0A0A0A"><path d="M8 5v14l11-7z"/></svg>
        </div>
      </div>
      <div style="padding:20px;">
        <span class="badge mb-12" style="display:inline-block;">{{ $tutorial->skill_level_label }}</span>
        <h3 style="font-size:15px; font-weight:600; margin:8px 0 6px;">{{ $tutorial->title }}</h3>
        <p class="text-faint" style="font-size:12.5px;">{{ Str::limit($tutorial->description, 90) }}</p>
        @if ($tutorial->source_channel)
          <div class="text-faint mono" style="font-size:10.5px; margin-top:10px;">via {{ $tutorial->source_channel }}</div>
        @endif
      </div>
    </a>
  @empty
    <div class="card text-dim" style="grid-column: 1 / -1; text-align:center; padding:44px;">
      @if (filled($search))
        No featured tutorial matches &ldquo;{{ $search }}&rdquo;.
      @else
        No featured tutorials at this level yet.
      @endif
      @if (auth()->user()?->displaysAs('admin'))
        <a href="{{ route('tutorials.create') }}" style="text-decoration:underline;">Add one.</a>
      @endif
    </div>
  @endforelse

</div>

@if ($featured->count() > $cardLimit)
  <div class="show-more-bar">
    <button type="button" class="btn btn-ghost btn-sm"
            data-expand="#featured-grid"
            aria-expanded="false"
            aria-controls="featured-grid"
            data-more="Show all {{ $featured->count() }} tutorials"
            data-less="Show fewer">
      Show all {{ $featured->count() }} tutorials
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
    </button>
  </div>
@endif

{{-- Global contributions --}}
<div class="card" id="contributions">
  <div class="flex justify-between items-center mb-8" style="flex-wrap:wrap; gap:14px;">
    <div>
      <div class="eyebrow">Global contributions</div>
      <h3 class="display-3 mt-12">From players around the world</h3>
    </div>
    @if (auth()->user()?->displaysAs('admin'))
      <a href="{{ route('tutorials.create') }}" class="btn btn-ghost btn-sm">Submit a tutorial</a>
    @endif
  </div>
  <table class="mt-20" id="contributions-table">
    <thead>
      <tr><th>Tutorial</th><th>Contributor</th><th>Level</th><th>Duration</th><th>Views</th></tr>
    </thead>
    <tbody>
      @forelse ($contributions as $tutorial)
        <tr class="{{ $loop->index >= $contributionLimit ? 'is-collapsed' : '' }}"
            @if ($loop->index >= $contributionLimit) data-extra @endif>
          <td style="font-weight:500;">
            <a href="{{ route('tutorials.show', $tutorial) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $tutorial->title }}</a>
          </td>
          <td><span class="text-dim">{{ $tutorial->contributor_name }}@if ($tutorial->contributor_country) — {{ $tutorial->contributor_country }}@endif</span></td>
          <td><span class="badge">{{ $tutorial->skill_level_label }}</span></td>
          <td class="mono">{{ $tutorial->duration ?? '—' }}</td>
          <td class="mono">{{ number_format($tutorial->views) }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="text-faint" style="text-align:center;">No community contributions to show.</td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($contributions->count() > $contributionLimit)
    <div class="show-more-row">
      <button type="button" class="btn btn-ghost btn-sm"
              data-expand="#contributions-table"
              aria-expanded="false"
              aria-controls="contributions-table"
              data-more="Show all {{ $contributions->count() }} contributions"
              data-less="Show fewer">
        Show all {{ $contributions->count() }} contributions
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
      </button>
    </div>
  @endif
</div>

{{-- Manage tutorials — administrators only (FR06, NFR05). --}}
@if (auth()->user()?->displaysAs('admin'))
<div class="card mt-32">
  <div class="mb-8">
    <div class="eyebrow">Admin</div>
    <h3 class="display-3 mt-12">Manage tutorials</h3>
    <p class="text-faint mt-8" style="font-size:12.5px; max-width:560px;">
      Add, edit or remove any entry in the library. This panel moves behind the
      administrator role once the User Management module is built.
      @if ($allTutorials->count() > $manageLimit)
        Showing the {{ $manageLimit }} most recent of {{ $allTutorials->count() }}.
      @endif
    </p>
  </div>
  <table class="mt-20" id="manage-table">
    <thead>
      <tr><th>Tutorial</th><th>Level</th><th>Type</th><th>Views</th><th style="text-align:right;">Actions</th></tr>
    </thead>
    <tbody>
      @forelse ($allTutorials as $tutorial)
        <tr class="{{ $loop->index >= $manageLimit ? 'is-collapsed' : '' }}"
            @if ($loop->index >= $manageLimit) data-extra @endif>
          <td style="font-weight:500;">
            <a href="{{ route('tutorials.show', $tutorial) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $tutorial->title }}</a>
          </td>
          <td><span class="badge">{{ $tutorial->skill_level_label }}</span></td>
          <td class="text-faint">{{ $tutorial->isContribution() ? 'Community' : 'Featured' }}</td>
          <td class="mono">{{ number_format($tutorial->views) }}</td>
          <td>
            <div class="flex gap-8" style="justify-content:flex-end;">
              <a href="{{ route('tutorials.edit', $tutorial) }}" class="btn btn-ghost btn-sm">Edit</a>
              <form action="{{ route('tutorials.destroy', $tutorial) }}" method="POST" onsubmit="return confirm('Remove this tutorial? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="text-faint" style="text-align:center;">The library is empty. <a href="{{ route('tutorials.create') }}" style="text-decoration:underline;">Add the first tutorial.</a></td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($allTutorials->count() > $manageLimit)
    <div class="show-more-row">
      <button type="button" class="btn btn-ghost btn-sm"
              data-expand="#manage-table"
              aria-expanded="false"
              aria-controls="manage-table"
              data-more="Show all {{ $allTutorials->count() }} tutorials"
              data-less="Show fewer">
        Show all {{ $allTutorials->count() }} tutorials
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
      </button>
    </div>
  @endif
</div>
@endif

@endsection

@push('scripts')
<script>
/** Expand and collapse the long sections of the Tutorial Hub. */
document.querySelectorAll('[data-expand]').forEach(function (button) {
  button.addEventListener('click', function () {
    var container = document.querySelector(button.getAttribute('data-expand'));
    if (!container) { return; }

    var expanded = button.getAttribute('aria-expanded') === 'true';

    container.querySelectorAll('[data-extra]').forEach(function (element) {
      element.classList.toggle('is-collapsed', expanded);
    });

    button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    button.childNodes[0].nodeValue = expanded
      ? button.getAttribute('data-more')
      : button.getAttribute('data-less');

    var arrow = button.querySelector('svg');
    if (arrow) {
      arrow.style.transform = expanded ? '' : 'rotate(180deg)';
    }

    // Scroll back to the section when collapsing.
    if (expanded) {
      container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  });
});
</script>
@endpush
