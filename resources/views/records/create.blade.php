@extends('layouts.app')

@section('title', 'Log a record — DiaHub')
@section('topbar-eyebrow', 'COMMUNITY RECORDS')
@section('topbar-title', 'Log a record')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Community Records</div>
    <h1 class="display-2 mt-12">Log a record</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Every record on the board is backed by a video, so a link to one is
      needed. An administrator watches it before the record is added.
    </p>
  </div>
  <a href="{{ route('records.index') }}" class="btn btn-ghost">Not now</a>
</div>

@include('partials._error-summary')

<div class="card" style="max-width:640px;">
  <form method="POST" action="{{ route('records.store') }}">
    @csrf

    <div class="eyebrow mb-16">What you did</div>

    <x-field name="trick" label="Trick"
             hint="— records are grouped by this name">
      <input type="text" id="trick" name="trick" maxlength="100" required
             list="known-tricks" autocomplete="off"
             placeholder="two diabolo shuffle"
             value="{{ old('trick') }}">
      <datalist id="known-tricks">
        @foreach ($suggestedTricks as $trick)
          <option value="{{ $trick }}"></option>
        @endforeach
      </datalist>
    </x-field>

    <x-field name="catches" label="Catches">
      <input type="number" id="catches" name="catches" min="1" max="1000000" required
             inputmode="numeric" value="{{ old('catches') }}">
    </x-field>

    <x-field name="achieved_on" label="Date achieved">
      <input type="date" id="achieved_on" name="achieved_on" required
             max="{{ now()->toDateString() }}"
             value="{{ old('achieved_on', now()->toDateString()) }}">
    </x-field>

    <div class="eyebrow mb-16 mt-24">The evidence</div>

    <x-field name="video_url" label="Video of the record"
             hint="— a YouTube, youtu.be or Shorts address">
      <input type="url" id="video_url" name="video_url" maxlength="255" required
             placeholder="https://www.youtube.com/watch?v=..."
             value="{{ old('video_url') }}">
    </x-field>

    <x-field name="note" label="Anything the reviewer should know" hint="(optional)">
      <textarea id="note" name="note" rows="3" maxlength="500"
                placeholder="Where it was filmed, which diabolo, where in the clip the count starts.">{{ old('note') }}</textarea>
    </x-field>

    <div class="flex gap-10 mt-24" style="flex-wrap:wrap;">
      <button type="submit" class="btn btn-primary">
        Submit for review
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
      <a href="{{ route('records.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>

@endsection
