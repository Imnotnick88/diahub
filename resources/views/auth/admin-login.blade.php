@extends('auth.layout')

@section('title', 'Administrator sign-in — DiaHub')

@section('content')

<div class="badge mb-24" style="display:inline-flex;">Restricted</div>

<h1 class="display-3">Administrator sign-in</h1>
<p class="text-dim mt-8 mb-24" style="font-size:13.5px;">
  This entrance accepts administrator accounts only. If you are a student
  or tutor, use the <a href="{{ route('login') }}" style="text-decoration:underline;">usual sign-in page</a>.
</p>

<form id="login-form" novalidate onsubmit="return false;">
  <div class="field">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" placeholder="admin@example.com" autocomplete="email" required>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" placeholder="••••••••••" autocomplete="current-password" required>
  </div>
  <div class="flex justify-between items-center mb-24" style="font-size:12.5px;">
    <span class="text-faint">Access is checked against your account role.</span>
    <a class="text-dim" href="#" id="forgot-password">Forgot password?</a>
  </div>
  <button class="btn btn-primary btn-block" type="submit" id="submit-btn">
    <span data-label>Sign in</span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
  </button>
</form>

@endsection

@push('scripts')
@include('auth._firebase', ['mode' => 'login', 'adminOnly' => true])
@endpush
