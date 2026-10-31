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
<title>@yield('title', 'DiaHub')</title>
<meta name="description" content="@yield('description', 'DiaHub centralises diabolo tutorials, tutor booking, an AI coach, a siteswap simulator and a player directory in one platform.')">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<style>
  /* The chrome this layout draws for itself. */
  .lp-nav{
    position:fixed; top:0; left:0; right:0; z-index:50;
    display:flex; align-items:center; justify-content:space-between;
    padding:26px 48px; mix-blend-mode:difference;
  }
  .lp-logo{ font-family:var(--font-display); font-weight:700; font-size:15px; letter-spacing:.02em; display:flex; align-items:center; gap:10px; }
  .lp-logo svg{ width:22px; height:22px; }
  .lp-links{ display:flex; gap:36px; font-size:13px; color:var(--white-dim); align-items:center; }
  .lp-footer{ padding:60px 48px; border-top:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; font-size:12.5px; color:var(--white-faint); flex-wrap:wrap; gap:16px; }

  @media(max-width:980px){
    .lp-nav{ padding:20px 22px; }
    .lp-links{ gap:20px; }
    .lp-footer{ padding:40px 22px; }
  }
</style>
@stack('styles')
</head>
<body>

<nav class="lp-nav">
  <a href="{{ route('landing') }}" class="lp-logo">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><path d="M11 12h2"/></svg>
    DiaHub
  </a>
  <div class="lp-links nav-theme-toggle">
    <a href="#modules">Modules</a>
    <a href="#platform">Platform</a>
    @auth
      <a href="{{ route('home') }}">Dashboard</a>
    @else
      <a href="{{ route('login') }}">Sign in</a>
    @endauth
    <button class="theme-toggle" type="button" aria-label="Toggle light and dark theme" style="mix-blend-mode:normal;">
      <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/></svg>
      <span class="knob"></span>
    </button>
  </div>
</nav>

@yield('content')

<footer class="lp-footer">
  <span>DiaHub &mdash; Diabolo Web Application, 2025/26</span>
  <span>Tunku Abdul Rahman University of Management and Technology</span>
</footer>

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
