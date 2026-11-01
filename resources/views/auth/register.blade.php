@extends('auth.layout')

@section('title', 'Create account — DiaHub')

@section('content')

<h1 class="display-3">Create your account</h1>
<p class="text-dim mt-8 mb-24" style="font-size:13.5px;">Join the DiaHub community in under a minute.</p>

<div class="role-toggle" role="radiogroup" aria-label="Account type">
  @foreach ($roles as $role)
    <label>
      <input type="radio" name="role" value="{{ $role }}" @checked($loop->first)>
      <span>{{ $role === 'user' ? 'Normal user' : ucfirst($role) }}</span>
    </label>
  @endforeach
</div>

<form id="register-form" novalidate onsubmit="return false;">
  <div class="field">
    <label for="name">Full name</label>
    <input id="name" name="name" type="text" placeholder="Sam Wei Li" autocomplete="name" required>
  </div>
  <div class="field">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password"
           aria-describedby="pw-rules" required>
  </div>

  {{-- Each rule ticks as the password is typed. --}}
  <ul class="pw-rules" id="pw-rules" aria-live="polite">
    <li data-rule="length">At least 8 characters</li>
    <li data-rule="upper">A capital letter (A-Z)</li>
    <li data-rule="number">A number (0-9)</li>
    <li data-rule="symbol">A symbol, such as ! @ # $ %</li>
  </ul>

  {{-- Typing the password twice. --}}
  <div class="field">
    <label for="password_confirmation">Confirm password</label>
    <input id="password_confirmation" name="password_confirmation" type="password"
           placeholder="Type it once more" autocomplete="new-password" required>
  </div>

  <p class="match-hint" id="match-hint" role="status" aria-live="polite"></p>

  <button class="btn btn-primary btn-block mt-8" type="submit" id="submit-btn">
    <span data-label>Create account</span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
  </button>
</form>

<div class="divider-or">Or continue with</div>

{{-- The same button as on the sign-in page. --}}
<button class="btn btn-ghost btn-block" type="button" id="google-btn">
  @include('auth._google-mark')
  <span data-label>Continue with Google</span>
</button>

<p class="text-faint mt-16" style="font-size:12px; line-height:1.6;">
  Choose <strong>Tutor</strong> if you intend to offer lessons through the tutor
  scheduling module. Tutor accounts are verified: you will be asked for a
  certificate or other evidence of your teaching experience, and an
  administrator reviews it before tutor access is granted. Your account works
  as a normal user meanwhile.
</p>

@endsection

@push('scripts')
@include('auth._firebase', ['mode' => 'register'])
@endpush
