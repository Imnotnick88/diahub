@extends('layouts.app')

@section('title', 'Request a change — DiaHub')
@section('topbar-eyebrow', 'TUTOR')
@section('topbar-title', 'My requests')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Change request</div>
    <h1 class="display-2 mt-12">Request a change</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      Propose changes to &ldquo;{{ $tutorial->title }}&rdquo;. The tutorial stays as it is
      until an administrator approves them.
    </p>
  </div>
  <a href="{{ route('tutorials.show', $tutorial) }}" class="btn btn-ghost">Cancel</a>
</div>

<div class="grid" style="grid-template-columns: minmax(0,2fr) minmax(0,1fr); align-items:start;">

  <div class="card">
    <form action="{{ route('requests.update', $tutorial) }}" method="POST">
      @csrf
      @include('tutorials._form')

      <hr class="string-divider mb-24">

      <x-field name="reason" label="Why this change?" hint="(optional)">
        <textarea id="reason" name="reason" rows="2" maxlength="500"
                  placeholder="For example: the skill level should be advanced, this is a two-diabolo trick.">{{ old('reason') }}</textarea>
      </x-field>

      <div class="flex gap-14 mt-24">
        <button type="submit" class="btn btn-primary">Send for review</button>
        <a href="{{ route('tutorials.show', $tutorial) }}" class="btn btn-text">Cancel</a>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="eyebrow">Or</div>
    <h3 class="display-3 mt-12 mb-8">Request removal</h3>
    <p class="text-faint" style="font-size:12.5px;">
      Ask for this tutorial to be taken out of the library. An administrator
      decides, and nothing is removed until they approve it.
    </p>

    <form action="{{ route('requests.destroy', $tutorial) }}" method="POST" class="mt-20">
      @csrf
      <x-field name="reason" id="removal-reason" label="Reason" hint="(required)">
        <textarea id="removal-reason" name="reason" rows="3" maxlength="500" required
                  placeholder="For example: the video has been made private by its channel."></textarea>
      </x-field>
      <button type="submit" class="btn btn-danger-ghost btn-block"
              onsubmit="return confirm('Send a removal request?');">
        Request removal
      </button>
    </form>
  </div>

</div>

@endsection
