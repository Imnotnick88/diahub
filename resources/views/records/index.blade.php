@extends('layouts.app')

@section('title', 'Community Records — DiaHub')
@section('topbar-eyebrow', 'COMMUNITY RECORDS')
@section('topbar-title', 'Community Records')

@push('styles')
<style>
  .board-picker{ display:flex; gap:8px; flex-wrap:wrap; }
  .board-tab{ display:inline-flex; align-items:baseline; gap:8px; padding:9px 15px;
              border:1px solid var(--line); border-radius:999px; font-size:12.5px;
              color:var(--white-dim); }
  .board-tab:hover{ border-color:var(--line-strong); color:var(--white); }
  .board-tab.active{ background:var(--white); color:var(--black); border-color:var(--white); }
  .board-tab .tally{ font-family:var(--font-mono); font-size:10.5px; opacity:.65; }

  .standing{ display:flex; align-items:center; gap:18px; padding:16px 18px;
             border:1px solid var(--line); border-radius:var(--radius-m);
             background:var(--black-card); }
  .standing + .standing{ margin-top:10px; }
  .standing.is-first{ border-color:var(--line-strong); }

  .place{ font-family:var(--font-mono); font-size:19px; min-width:42px; color:var(--white-faint); }
  .standing.is-first .place{ color:var(--white); }

  .standing-who{ flex:1; min-width:0; }
  .standing-who .name{ font-size:15px; }
  .standing-who .when{ font-size:11.5px; color:var(--white-faint); margin-top:3px; }

  .tally-big{ font-family:var(--font-mono); font-size:21px; white-space:nowrap; }
  .tally-big span{ font-size:11px; color:var(--white-faint); margin-left:5px; }

  .evidence{ display:block; width:104px; height:59px; border-radius:6px; overflow:hidden;
             border:1px solid var(--line); background:var(--black-soft); flex:none; position:relative; }
  .evidence img{ width:100%; height:100%; object-fit:cover; display:block; }
  .evidence::after{ content:'▶'; position:absolute; inset:0; display:flex; align-items:center;
                    justify-content:center; font-size:15px; color:#fff;
                    background:rgba(0,0,0,.34); }
  .evidence:hover::after{ background:rgba(0,0,0,.12); }

  .mine-row{ display:flex; align-items:center; gap:16px; padding:13px 16px;
             border:1px solid var(--line); border-radius:var(--radius-m); }
  .mine-row + .mine-row{ margin-top:8px; }

  @media(max-width:620px){
    .standing{ flex-wrap:wrap; gap:12px; }
    .evidence{ width:84px; height:48px; }
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 08</div>
    <h1 class="display-2 mt-12">Community Records</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Personal bests, each one backed by a video. Boards are kept per
      trick, because catches only mean something next to the same trick.
    </p>
  </div>

  @auth
    <a href="{{ route('records.create') }}" class="btn btn-primary btn-sm">Log a record
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
    </a>
  @else
    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in to log a record</a>
  @endauth
</div>

@if (session('status'))
  <p class="badge mb-24">{{ session('status') }}</p>
@endif

<div class="mb-24">
  <span class="badge">{{ $totalRecords }} {{ Str::plural('record', $totalRecords) }} on
    {{ $totalTricks }} {{ Str::plural('board', $totalTricks) }}</span>
</div>

@if ($boards->isEmpty())

  <div class="empty-state">
    <h2 class="h3">No records yet</h2>
    <p class="text-dim mt-8" style="max-width:420px;">
      Nothing has been logged and approved so far. The first record on a
      trick starts its board.
    </p>
    @auth
      <a href="{{ route('records.create') }}" class="btn btn-primary btn-sm mt-16">Log the first one</a>
    @endauth
  </div>

@else

  <div class="board-picker mb-24">
    @foreach ($boards as $board)
      <a href="{{ route('records.index', ['trick' => $board->trick]) }}"
         class="board-tab {{ $board->trick === $chosen ? 'active' : '' }}">
        {{ $board->trick }}
        <span class="tally">{{ $board->entries }}</span>
      </a>
    @endforeach
  </div>

  <h2 class="h3 mb-16">{{ $chosen }}</h2>

  @foreach ($standings as $at => $record)
    <div class="standing {{ $at === 0 ? 'is-first' : '' }}">
      <div class="place">{{ str_pad($at + 1, 2, '0', STR_PAD_LEFT) }}</div>

      <div class="standing-who">
        <div class="name">{{ $record->user?->name ?? 'A member' }}</div>
        <div class="when">{{ $record->achieved_on->format('j M Y') }}</div>
      </div>

      <div class="tally-big">{{ number_format($record->catches) }}<span>catches</span></div>

      @if ($record->video_url)
        <a class="evidence" href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer"
           aria-label="Watch the video of this record">
          @if ($record->thumbnail_url)
            <img src="{{ $record->thumbnail_url }}" alt="" loading="lazy">
          @endif
        </a>
      @endif
    </div>
  @endforeach

@endif

@auth
  <h2 class="h3 mt-40 mb-16">My records</h2>

  @if ($mine->isEmpty())
    <p class="text-dim">You have not logged anything yet.</p>
  @else
    @foreach ($mine as $record)
      <div class="mine-row">
        <div style="flex:1; min-width:0;">
          <div style="font-size:14px;">{{ $record->trick }}</div>
          <div class="text-faint" style="font-size:11.5px; margin-top:3px;">
            {{ $record->catches_label }} &middot; {{ $record->achieved_on->format('j M Y') }}
          </div>
          @if ($record->isRejected() && $record->review_note)
            <div class="field-error" style="margin-top:6px;">{{ $record->review_note }}</div>
          @endif
        </div>

        <span class="badge">{{ $record->status_label }}</span>

        <form method="POST" action="{{ route('records.destroy', $record) }}"
              onsubmit="return confirm('Remove this record?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-ghost btn-sm">Remove</button>
        </form>
      </div>
    @endforeach
  @endif
@endauth

@endsection
