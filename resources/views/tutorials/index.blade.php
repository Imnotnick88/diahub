@extends('layouts.app')

@section('title', 'Tutorial Hub — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Tutorial Hub')

@php
  // How many entries each section shows before the "Show all" control.
  $cardLimit = 6;
  $contributionLimit = 5;
@endphp

@push('styles')
<style>
  /* Collapsed rows and cards. */
  .is-collapsed{ display:none !important; }

  /* Sits below the grid, never pulled up into it. */
  .show-more-bar{ display:flex; justify-content:center; margin:0 0 40px; }
  .show-more-row{ text-align:center; padding-top:18px; }
  [data-expand] svg{ transition:transform .18s ease; }

  /* All tutorials: sort and filter. */
  .browse-filters{ display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
  .browse-filters label{ display:flex; flex-direction:column; gap:5px; }
  .browse-filters label span{
    font-family:var(--font-mono); font-size:10.5px; letter-spacing:.06em;
    text-transform:uppercase; color:var(--white-faint);
  }
  .browse-filters select{
    padding:9px 13px; font-size:13px; border-radius:var(--radius-s);
    border:1px solid var(--line); background:var(--black-soft); color:var(--white);
    min-width:150px;
  }
  .browse-count{ font-size:11px; margin-left:auto; padding-bottom:10px; }
  .table-scroll{ overflow-x:auto; }
  .browse-title{ display:flex; align-items:center; gap:12px; font-weight:500; }
  .browse-title img{ width:64px; height:36px; object-fit:cover; border-radius:4px; flex-shrink:0; background:var(--black-soft); }
  .browse-title span{ text-decoration:underline; text-underline-offset:3px; }
  @media(max-width:600px){
    .browse-filters label{ flex:1 1 140px; }
    .browse-filters select{ min-width:0; width:100%; }
    .browse-count{ margin-left:0; width:100%; padding:0; }
  }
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

{{-- Personal Practice Plan: a four-week plan built from this library. --}}
<div class="card card-tight mb-32 flex justify-between items-center gap-14" style="flex-wrap:wrap;">
  <div>
    <div class="eyebrow">Personal Practice Plan</div>
    <p class="text-dim mt-8" style="font-size:13px; max-width:620px; line-height:1.7;">
      Not sure where to start? Give your level, a goal such as "learn 2 diabolos"
      and your weekly practice time, and the AI builds a four-week plan from the
      tutorials on this page.
    </p>
  </div>
  @auth
    @include('partials._action', ['href' => route('tutorials.plans.index'), 'label' => 'Build my practice plan', 'class' => 'btn btn-primary btn-sm'])
  @else
    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in to build a plan</a>
  @endauth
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

{{-- Every tutorial in one list, sorted and filtered in the browser.
     Administrators also get Edit and Delete here (FR06, NFR05). --}}
@php
  $isAdmin = auth()->user()?->displaysAs('admin');

  // "1:02:03" or "12:05" as seconds, so the list can be sorted by length.
  $seconds = function (?string $duration): int {
      if (! $duration || ! preg_match('/^\d+(:\d{1,2}){0,2}$/', trim($duration))) {
          return 0;
      }

      return array_reduce(explode(':', trim($duration)), fn ($total, $part) => $total * 60 + (int) $part, 0);
  };
@endphp

<div class="card mt-32" id="browse">
  <div class="flex justify-between items-center mb-8" style="flex-wrap:wrap; gap:14px;">
    <div>
      <div class="eyebrow">{{ $isAdmin ? 'Library and management' : 'Browse the library' }}</div>
      <h3 class="display-3 mt-12">All tutorials</h3>
      <p class="text-faint mt-8" style="font-size:12.5px; max-width:560px;">
        The most watched come first. Sort and filter to find what to learn next.
      </p>
    </div>
    @if ($isAdmin)
      <a href="{{ route('tutorials.create') }}" class="btn btn-ghost btn-sm">Add tutorial</a>
    @endif
  </div>

  <div class="browse-filters mt-20" role="group" aria-label="Sort and filter the tutorials">
    <label>
      <span>Sort by</span>
      <select id="browse-sort">
        <option value="views">Most viewed</option>
        <option value="newest">Newest first</option>
        <option value="oldest">Oldest first</option>
        <option value="title">Title A to Z</option>
        <option value="shortest">Shortest first</option>
        <option value="longest">Longest first</option>
      </select>
    </label>
    <label>
      <span>Type</span>
      <select id="browse-type">
        <option value="all">All types</option>
        <option value="featured">Featured</option>
        <option value="community">Community</option>
      </select>
    </label>
    <label>
      <span>Level</span>
      <select id="browse-level">
        <option value="all">All levels</option>
        @foreach ($skillLevels as $level)
          <option value="{{ $level }}">{{ ucfirst($level) }}</option>
        @endforeach
      </select>
    </label>
    <span class="text-faint mono browse-count" id="browse-count" aria-live="polite"></span>
  </div>

  <div class="table-scroll">
    <table class="mt-20" id="browse-table">
      <thead>
        <tr>
          <th style="width:44px;">#</th>
          <th>Tutorial</th>
          <th>Level</th>
          <th>Type</th>
          <th>Duration</th>
          <th>Views</th>
          @if ($isAdmin)<th style="text-align:right;">Actions</th>@endif
        </tr>
      </thead>
      <tbody>
        @foreach ($allTutorials as $tutorial)
          <tr data-row
              data-views="{{ (int) $tutorial->views }}"
              data-created="{{ $tutorial->created_at?->timestamp ?? 0 }}"
              data-title="{{ Str::lower($tutorial->title) }}"
              data-seconds="{{ $seconds($tutorial->duration) }}"
              data-type="{{ $tutorial->isContribution() ? 'community' : 'featured' }}"
              data-level="{{ $tutorial->skill_level }}">
            <td class="mono text-faint" data-rank></td>
            <td>
              <a href="{{ route('tutorials.show', $tutorial) }}" class="browse-title">
                @if ($tutorial->thumbnail_url)
                  <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy"
                       onerror="this.style.visibility='hidden';">
                @endif
                <span>{{ $tutorial->title }}</span>
              </a>
            </td>
            <td><span class="badge">{{ $tutorial->skill_level_label }}</span></td>
            <td class="text-faint">
              {{ $tutorial->isContribution() ? 'Community' : 'Featured' }}
              @if ($tutorial->isContribution() && $tutorial->contributor_country)
                <div class="mono" style="font-size:10.5px;">{{ $tutorial->contributor_country }}</div>
              @endif
            </td>
            <td class="mono">{{ $tutorial->duration ?? '—' }}</td>
            <td class="mono">{{ number_format($tutorial->views) }}</td>
            @if ($isAdmin)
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
            @endif
          </tr>
        @endforeach
        <tr id="browse-empty" class="is-collapsed">
          <td colspan="{{ $isAdmin ? 7 : 6 }}" class="text-faint" style="text-align:center;">
            @if ($allTutorials->isEmpty())
              The library is empty.
              @if ($isAdmin)<a href="{{ route('tutorials.create') }}" style="text-decoration:underline;">Add the first tutorial.</a>@endif
            @else
              No tutorial matches these filters.
            @endif
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="show-more-row">
    <button type="button" class="btn btn-ghost btn-sm is-collapsed" id="browse-more" aria-controls="browse-table" aria-expanded="false">
      <span data-label>Show all</span>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
    </button>
  </div>
</div>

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

/** All tutorials: sort, filter and show a page at a time, without reloading. */
(function () {
  var table = document.getElementById('browse-table');
  if (!table) { return; }

  var LIMIT = 10;
  var body = table.tBodies[0];
  var rows = Array.prototype.slice.call(body.querySelectorAll('[data-row]'));
  var empty = document.getElementById('browse-empty');
  var count = document.getElementById('browse-count');
  var more = document.getElementById('browse-more');
  var controls = {
    sort: document.getElementById('browse-sort'),
    type: document.getElementById('browse-type'),
    level: document.getElementById('browse-level'),
  };
  var showAll = false;

  var ORDER = {
    views:    function (a, b) { return b.dataset.views - a.dataset.views; },
    newest:   function (a, b) { return b.dataset.created - a.dataset.created; },
    oldest:   function (a, b) { return a.dataset.created - b.dataset.created; },
    title:    function (a, b) { return a.dataset.title.localeCompare(b.dataset.title); },
    // Tutorials without a duration go last either way.
    shortest: function (a, b) { return (Number(a.dataset.seconds) || Infinity) - (Number(b.dataset.seconds) || Infinity); },
    longest:  function (a, b) { return b.dataset.seconds - a.dataset.seconds; },
  };

  // The choice is kept in the address, so a reload keeps the same view.
  var address = new URL(window.location.href);
  Object.keys(controls).forEach(function (key) {
    var wanted = address.searchParams.get('browse_' + key);
    if (wanted && controls[key].querySelector('option[value="' + wanted + '"]')) {
      controls[key].value = wanted;
    }
  });

  function remember() {
    if (!window.history || !window.history.replaceState) { return; }
    var url = new URL(window.location.href);
    Object.keys(controls).forEach(function (key) {
      var defaultValue = key === 'sort' ? 'views' : 'all';
      if (controls[key].value === defaultValue) { url.searchParams.delete('browse_' + key); }
      else { url.searchParams.set('browse_' + key, controls[key].value); }
    });
    window.history.replaceState(null, '', url.toString());
  }

  function render() {
    var sort = ORDER[controls.sort.value] || ORDER.views;
    var type = controls.type.value;
    var level = controls.level.value;

    var matching = rows.filter(function (row) {
      return (type === 'all' || row.dataset.type === type)
          && (level === 'all' || row.dataset.level === level);
    }).sort(sort);

    rows.forEach(function (row) { row.classList.add('is-collapsed'); });

    matching.forEach(function (row, index) {
      body.insertBefore(row, empty);
      row.querySelector('[data-rank]').textContent = index + 1;
      row.classList.toggle('is-collapsed', !showAll && index >= LIMIT);
    });

    empty.classList.toggle('is-collapsed', matching.length > 0);
    count.textContent = matching.length + ' of ' + rows.length + ' tutorials';

    var hidden = matching.length > LIMIT;
    more.classList.toggle('is-collapsed', !hidden);
    more.setAttribute('aria-expanded', showAll ? 'true' : 'false');
    more.querySelector('[data-label]').textContent = showAll ? 'Show fewer' : 'Show all ' + matching.length;
    more.querySelector('svg').style.transform = showAll ? 'rotate(180deg)' : '';
  }

  Object.keys(controls).forEach(function (key) {
    controls[key].addEventListener('change', function () {
      showAll = false;
      remember();
      render();
    });
  });

  more.addEventListener('click', function () {
    showAll = !showAll;
    render();
    if (!showAll) { table.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  });

  render();
})();
</script>
@endpush
