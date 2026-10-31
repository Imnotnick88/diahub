@extends('layouts.app')

@section('title', $tutorial->title.' — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Tutorial Hub')

@push('styles')
<style>
  .video-frame{ position:relative; width:100%; aspect-ratio:16/9; background:linear-gradient(135deg,#232323,#0e0e0e); border-radius:var(--radius-m); overflow:hidden; display:flex; align-items:center; justify-content:center; }
  .video-frame iframe{ position:absolute; inset:0; width:100%; height:100%; border:0; }
  .meta-row{ display:flex; flex-wrap:wrap; gap:26px; margin-top:22px; }
  .meta-row .k{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.08em; text-transform:uppercase; color:var(--white-faint); }
  .meta-row .v{ font-size:14px; margin-top:5px; }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">
      <a href="{{ route('tutorials.index') }}" style="text-decoration:underline; text-underline-offset:3px;">Tutorial Hub</a>
    </div>
    <h1 class="display-2 mt-12">{{ $tutorial->title }}</h1>
    <div class="flex items-center gap-10 mt-16">
      <span class="badge">{{ $tutorial->skill_level_label }}</span>
      @if ($tutorial->isContribution())
        <span class="text-dim" style="font-size:13px;">Contributed by {{ $tutorial->contributor_name }}@if ($tutorial->contributor_country), {{ $tutorial->contributor_country }}@endif</span>
      @elseif ($tutorial->source_channel)
        <span class="text-dim" style="font-size:13px;">
          From
          <a href="{{ $tutorial->source_channel_url }}" target="_blank" rel="noopener" style="text-decoration:underline; text-underline-offset:3px;">{{ $tutorial->source_channel }}</a>
          @if ($tutorial->playlist_title)
            &middot; {{ $tutorial->playlist_title }}
          @endif
        </span>
      @else
        <span class="text-faint" style="font-size:13px;">Featured tutorial</span>
      @endif
    </div>
  </div>
  @if (auth()->user()?->displaysAs('admin'))
    <div class="flex gap-10">
      <a href="{{ route('tutorials.edit', $tutorial) }}" class="btn btn-ghost">Edit</a>
      <form action="{{ route('tutorials.destroy', $tutorial) }}" method="POST" onsubmit="return confirm('Remove this tutorial? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger-ghost">Delete</button>
      </form>
    </div>
  @elseif (auth()->user()?->displaysAs('tutor') && $tutorial->isOwnedBy(auth()->user()))
    {{-- The submitting tutor may propose changes for admin approval. --}}
    <div class="flex items-center gap-10">
      @if ($tutorial->hasPendingRequest())
        <span class="badge">Change awaiting review</span>
      @else
        @include('partials._action', [
          'href' => route('requests.edit', $tutorial),
          'label' => 'Request a change',
          'class' => 'btn btn-ghost',
        ])
      @endif
    </div>
  @endif
</div>

<div class="grid" style="grid-template-columns: minmax(0,2fr) minmax(0,1fr); align-items:start;">

  <div class="card" style="padding:22px;">
    <div class="video-frame">
      @if ($tutorial->embed_url)
        <iframe
          src="{{ $tutorial->embed_url }}"
          title="{{ $tutorial->title }}"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen></iframe>
      @else
        <div style="text-align:center; padding:30px;">
          <div class="spin-ring" style="width:64px;height:64px;margin:0 auto 18px;"></div>
          <p class="text-dim" style="font-size:13.5px;">No video has been linked to this tutorial yet.</p>
          @if (auth()->user()?->displaysAs('admin'))
            <a href="{{ route('tutorials.edit', $tutorial) }}" class="btn btn-ghost btn-sm mt-16">Add a video link</a>
          @endif
        </div>
      @endif
    </div>

    @if ($tutorial->description)
      <p class="text-dim mt-24" style="font-size:14.5px; line-height:1.7;">{{ $tutorial->description }}</p>
    @endif

    <div class="meta-row">
      <div>
        <div class="k">Skill level</div>
        <div class="v">{{ $tutorial->skill_level_label }}</div>
      </div>
      <div>
        <div class="k">Duration</div>
        <div class="v mono">{{ $tutorial->duration ?? '—' }}</div>
      </div>
      <div>
        <div class="k">Views</div>
        <div class="v mono">{{ number_format($tutorial->views) }}</div>
      </div>
      <div>
        <div class="k">Added</div>
        <div class="v mono">{{ $tutorial->created_at?->format('d M Y') ?? '—' }}</div>
      </div>
    </div>

    @if ($tutorial->source_channel)
      <p class="text-faint mt-24" style="font-size:11.5px; line-height:1.6; border-top:1px solid var(--line); padding-top:18px;">
        This tutorial is hosted on YouTube by
        <a href="{{ $tutorial->source_channel_url }}" target="_blank" rel="noopener" style="text-decoration:underline;">{{ $tutorial->source_channel }}</a>
        and is played here through YouTube's embed player. DiaHub stores only the
        title, duration and video reference; all views count towards the original channel.
      </p>
    @endif
  </div>

  <div class="card">
    <div class="eyebrow">More at this level</div>
    <h3 class="display-3 mt-12 mb-16">{{ $tutorial->skill_level_label }}</h3>

    @forelse ($related as $item)
      <a href="{{ route('tutorials.show', $item) }}" class="flex gap-14 items-center" style="padding:14px 0; border-top:1px solid var(--line);">
        <div style="width:74px; height:46px; flex-shrink:0; border-radius:6px; overflow:hidden; background:linear-gradient(135deg,#232323,#0e0e0e); display:flex; align-items:center; justify-content:center;">
          @if ($item->thumbnail_url)
            <img src="{{ $item->thumbnail_url }}" alt="" style="width:100%; height:100%; object-fit:cover;">
          @else
            <svg width="14" height="14" viewBox="0 0 24 24" fill="var(--white-faint)"><path d="M8 5v14l11-7z"/></svg>
          @endif
        </div>
        <div style="min-width:0;">
          <div style="font-size:13.5px; font-weight:500;">{{ Str::limit($item->title, 38) }}</div>
          <div class="text-faint mono" style="font-size:11.5px; margin-top:3px;">{{ $item->duration ?? '—' }} · {{ number_format($item->views) }} views</div>
        </div>
      </a>
    @empty
      <p class="text-faint" style="font-size:13px;">No other tutorials at this level yet.</p>
    @endforelse

    <a href="{{ route('tutorials.index') }}" class="btn btn-ghost btn-block mt-24">Back to the hub</a>
  </div>

</div>

@endsection
