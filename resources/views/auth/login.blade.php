@extends('auth.layout')

@section('title', 'Sign in — DiaHub')

@section('content')

<h1 class="display-3">Welcome back</h1>
<p class="text-dim mt-8 mb-24" style="font-size:13.5px;">Sign in to continue where you left off.</p>

<form id="login-form" novalidate onsubmit="return false;">
  <div class="field">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" placeholder="••••••••••" autocomplete="current-password" required>
  </div>
  <div class="flex justify-between items-center mb-24" style="font-size:12.5px;">
    <label class="checkline"><input type="checkbox" id="remember" checked style="accent-color:#F7F7F5;"> Keep me signed in</label>
    <a class="text-dim" href="#" id="forgot-password">Forgot password?</a>
  </div>
  <button class="btn btn-primary btn-block" type="submit" id="submit-btn">
    <span data-label>Sign in</span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
  </button>
</form>

<div class="divider-or">Or continue with</div>

<button class="btn btn-ghost btn-block" type="button" id="google-btn">
  @include('auth._google-mark')
  <span data-label>Continue with Google</span>
</button>

@endsection

@push('scripts')
@include('auth._firebase', ['mode' => 'login'])
@endpush
