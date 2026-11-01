<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<script>
(function(){
  var saved = localStorage.getItem('diahub-theme');
  var theme = saved || ((window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark');
  document.documentElement.setAttribute('data-theme', theme);
})();
</script>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Sign in — DiaHub')</title>
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<style>
  .auth-shell{ min-height:100vh; display:grid; grid-template-columns:1fr 1fr; }
  .auth-visual{
    position:relative; overflow:hidden;
    border-right:1px solid var(--line);
    display:flex; align-items:center; justify-content:center;
    background:
      radial-gradient(ellipse at 30% 20%, rgba(255,255,255,0.05), transparent 60%),
      var(--black);
  }
  .auth-visual .rings{ position:relative; width:420px; height:420px; }
  .auth-visual .rings .a{ position:absolute; inset:0; }
  .auth-visual .rings .b{ position:absolute; inset:60px; animation-duration:20s; animation-direction:reverse; }
  .auth-visual .rings .c{ position:absolute; inset:120px; animation-duration:12s; }
  .auth-visual .core{ position:absolute; inset:170px; border-radius:50%; background:var(--grad-metal); box-shadow:0 0 100px rgba(255,255,255,.1); }
  .auth-visual .caption{ position:absolute; bottom:56px; left:56px; right:56px; }
  .auth-visual .caption blockquote{ font-family:var(--font-display); font-size:22px; line-height:1.35; font-weight:500; max-width:420px; margin:0; }
  .auth-visual .caption cite{ font-style:normal; font-family:var(--font-mono); font-size:11px; color:var(--white-faint); display:block; margin-top:16px; letter-spacing:.06em; }

  .auth-form{ display:flex; align-items:center; justify-content:center; padding:60px; }
  .auth-box{ width:100%; max-width:400px; }
  .auth-logo{ display:flex; align-items:center; gap:10px; font-family:var(--font-display); font-weight:700; font-size:15px; }
  .auth-logo svg{ width:22px; height:22px; }

  .role-toggle{ display:flex; border:1px solid var(--line); border-radius:999px; padding:4px; margin-bottom:32px; }
  .role-toggle label{ flex:1; }
  .role-toggle input{ position:absolute; opacity:0; pointer-events:none; }
  .role-toggle span{
    display:block; text-align:center; cursor:pointer;
    color:var(--white-faint); font-size:12.5px; font-family:var(--font-mono);
    letter-spacing:.04em; padding:9px 0; border-radius:999px; transition:all .18s ease;
  }
  .role-toggle input:checked + span{ background:var(--white); color:var(--black); }
  .role-toggle input:focus-visible + span{ outline:1.5px solid var(--silver-1); outline-offset:2px; }

  .auth-mode-tabs{ display:flex; gap:26px; margin-bottom:30px; }
  .auth-mode-tabs a{ font-size:14px; color:var(--white-faint); padding-bottom:10px; border-bottom:2px solid transparent; }
  .auth-mode-tabs a.active{ color:var(--white); border-color:var(--silver-1); }

  .divider-or{ display:flex; align-items:center; gap:14px; margin:26px 0; color:var(--white-faint); font-size:11px; font-family:var(--font-mono); text-transform:uppercase; letter-spacing:.1em; }
  .divider-or::before,.divider-or::after{ content:""; height:1px; flex:1; background:var(--line); }

  .auth-alert{
    border:1px solid rgba(255,107,87,.35); border-radius:var(--radius-s);
    padding:12px 14px; font-size:13px; color:var(--danger); margin-bottom:20px;
  }
  .auth-note{
    border:1px solid rgba(217,242,107,.3); border-radius:var(--radius-s);
    padding:12px 14px; font-size:13px; color:var(--white-dim); margin-bottom:20px;
  }
  .btn[disabled]{ opacity:.45; cursor:not-allowed; }

  /* Password confirmation on the registration form. */
  .match-hint{
    display:flex; align-items:center; gap:6px; min-height:17px;
    margin:-9px 0 18px; font-size:11.5px; line-height:1.4;
  }
  .match-hint svg{ width:12px; height:12px; flex-shrink:0; }
  .match-hint.is-good{ color:var(--success); }
  .match-hint.is-bad{ color:var(--danger); }
  .field input.is-bad{ border-color:var(--danger); }
  .field input.is-bad:focus{ border-color:var(--danger); }

  /* Password rules on the registration form. */
  .pw-rules{
    list-style:none; margin:-9px 0 18px; padding:0;
    display:grid; grid-template-columns:1fr 1fr; gap:4px 12px;
    font-size:11.5px; line-height:1.4; color:var(--white-faint);
  }
  .pw-rules li{ display:flex; align-items:center; gap:6px; }
  .pw-rules li::before{
    content:''; width:6px; height:6px; border-radius:50%;
    background:currentColor; opacity:.5; flex-shrink:0; margin:0 3px;
  }
  .pw-rules li.is-met{ color:var(--success); }
  .pw-rules li.is-met::before{
    width:12px; height:12px; margin:0; border-radius:0; opacity:1; background:none;
    content:'\2713'; font-size:12px; line-height:12px; text-align:center;
  }
  .pw-rules.show-missing li:not(.is-met){ color:var(--danger); }
  @media(max-width:420px){ .pw-rules{ grid-template-columns:1fr; } }

  @media(max-width:900px){ .auth-shell{ grid-template-columns:1fr; } .auth-visual{ display:none; } }
</style>
</head>
<body>

<div class="auth-shell">

  <div class="auth-visual">
    <div class="rings">
      <div class="spin-ring a" style="width:100%;height:100%;"></div>
      <div class="spin-ring b" style="width:auto;height:auto;"></div>
      <div class="spin-ring c" style="width:auto;height:auto;"></div>
      <div class="core"></div>
    </div>
    <div class="caption">
      <blockquote>&ldquo;The diabolo doesn't stay up because you hold it. It stays up because the string stays taut.&rdquo;</blockquote>
      <cite>&mdash; Diabolo Fundamentals, Tutorial Hub</cite>
    </div>
  </div>

  <div class="auth-form">
    <div class="auth-box">
      <div class="flex justify-between items-center" style="margin-bottom:52px;">
        <a href="{{ route('tutorials.index') }}" class="auth-logo">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><path d="M11 12h2"/></svg>
          DiaHub
        </a>
        <button class="theme-toggle" type="button" aria-label="Toggle light and dark theme">
          <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/></svg>
          <span class="knob"></span>
        </button>
      </div>

      {{--
          The administrator entrance offers no registration, so it shows no tabs either.
      --}}
      @unless (request()->routeIs('admin.login'))
        <div class="auth-mode-tabs">
          <a class="{{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Sign in</a>
          <a class="{{ request()->routeIs('register') ? 'active' : '' }}" href="{{ route('register') }}">Create account</a>
        </div>
      @endunless

      @if (session('status'))
        <div class="auth-note">{{ session('status') }}</div>
      @endif

      <div class="auth-alert hidden" id="auth-error" role="alert"></div>
      <div class="auth-note hidden" id="auth-info" role="status"></div>

      @yield('content')

      <p class="text-faint mt-24" style="font-size:11.5px; line-height:1.6;">
        By continuing you agree to DiaHub's community guidelines. Passwords are managed
        securely via Firebase Authentication and are never stored in DiaHub's database.
      </p>
    </div>
  </div>

</div>

<script>
document.querySelectorAll('.theme-toggle').forEach(function(btn){
  btn.addEventListener('click', function(){
    var html = document.documentElement;
    var next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    html.setAttribute('data-theme', next);
    localStorage.setItem('diahub-theme', next);
  });
});
</script>

@stack('scripts')
</body>
</html>
