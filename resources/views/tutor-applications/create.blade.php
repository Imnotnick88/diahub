@extends('layouts.app')

@section('title', 'Apply to become a tutor — DiaHub')
@section('topbar-eyebrow', 'TUTOR VERIFICATION')
@section('topbar-title', 'Become a tutor')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Verification</div>
    <h1 class="display-2 mt-12">Apply to become a tutor</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Tutor accounts are verified before they are granted. Tell us about your
      teaching experience and attach evidence, and an administrator will review it.
    </p>
  </div>
  <a href="{{ route('tutorials.index') }}" class="btn btn-ghost">Not now</a>
</div>

@if ($previous?->wasRejected())
  <div class="card mb-32" style="border-color:rgba(255,107,87,.35);">
    <span class="badge" style="color:var(--danger); border-color:rgba(255,107,87,.4);">Previously declined</span>
    @if ($previous->review_note)
      <p class="text-dim mt-12" style="font-size:13.5px;">{{ $previous->review_note }}</p>
    @endif
    <p class="text-faint mt-8" style="font-size:12.5px;">
      You are welcome to apply again with stronger evidence.
    </p>
  </div>
@endif

<div class="card" style="max-width:660px;">
  <form action="{{ route('tutor-application.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <x-field name="organisation" label="Club or organisation" hint="(optional)">
      <input type="text" id="organisation" name="organisation" maxlength="150"
             value="{{ old('organisation') }}"
             placeholder="e.g. Persatuan Diabolo Malaysia">
    </x-field>

    <x-field name="statement" label="Your diabolo teaching experience" hint="(at least 40 characters)">
      <textarea id="statement" name="statement" rows="5" maxlength="1500" required
                placeholder="How long have you taught, who have you taught, and what qualifications or competition results do you hold?">{{ old('statement') }}</textarea>
    </x-field>

    <x-field name="evidence" label="Evidence">
      <input type="file" id="evidence" name="evidence" accept=".pdf,.jpg,.jpeg,.png" required>
    </x-field>

    <p class="text-faint" style="font-size:12px; margin-top:-8px;">
      A coaching certificate, competition certificate, club letter or similar.
      PDF, JPG or PNG, up to 5&nbsp;MB. Your file is stored privately and is
      visible only to you and the reviewing administrator.
    </p>

    <div class="flex gap-14 mt-24">
      <button type="submit" class="btn btn-primary">Send application</button>
      <a href="{{ route('tutorials.index') }}" class="btn btn-text">Cancel</a>
    </div>
  </form>
</div>

<div class="card mt-32" style="max-width:660px;">
  <div class="eyebrow">What happens next</div>
  <ol class="text-dim mt-16" style="font-size:13.5px; line-height:1.9; padding-left:20px; margin:0;">
    <li>Your account works as a normal user in the meantime.</li>
    <li>An administrator reviews your evidence.</li>
    <li>If approved, tutor tools appear the next time you sign in.</li>
    <li>If declined, you will see the reason and may apply again.</li>
  </ol>
</div>

@endsection
