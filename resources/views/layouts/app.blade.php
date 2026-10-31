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
{{-- Read by the pages that post with fetch rather than with a form. --}}
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'DiaHub')</title>
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<style>
  /* A control that is shown but deliberately does nothing. */
  .is-inert{ opacity:.45; cursor:not-allowed; pointer-events:auto; }

  /* A field validation has rejected: label, border and message agree. */
  .field.has-error label{ color:var(--danger); }
  .field.has-error input,
  .field.has-error select,
  .field.has-error textarea{
    border-color:var(--danger);
    background:rgba(255,107,87,.06);
  }
  .field.has-error input:focus,
  .field.has-error select:focus,
  .field.has-error textarea:focus{ border-color:var(--danger); }
  .field-error{
    display:flex; align-items:flex-start; gap:7px; margin:0;
    color:var(--danger); font-size:12px; line-height:1.55;
  }
  .field-error svg{ width:13px; height:13px; flex-shrink:0; margin-top:2px; }

  .error-summary{ border-color:rgba(255,107,87,.35); padding:16px 22px; }
  .error-summary-mark{ width:17px; height:17px; color:var(--danger); flex-shrink:0; }
  .error-summary-list{ margin:12px 0 0; padding-left:26px; font-size:13.5px; line-height:1.9; }
  .error-summary-list a{ color:var(--danger); text-decoration:underline; text-underline-offset:3px; }

  /* The anchors in that list jump to a field; keep it clear of the bar. */
  .field input, .field select, .field textarea{ scroll-margin-top:100px; }

  .preview-banner{
    display:flex; align-items:center; gap:16px; flex-wrap:wrap;
    padding:14px 20px; margin-bottom:24px;
    border:1px solid var(--line-strong); border-radius:var(--radius-m);
    background:var(--black-card);
    border-left:3px solid var(--success);
  }
  .preview-badge{ color:var(--success); border-color:rgba(217,242,107,.45); }
  .preview-copy{ flex:1; min-width:240px; font-size:13px; line-height:1.6; }
  .preview-copy strong{ display:block; }
  .preview-actions{ display:flex; gap:8px; flex-wrap:wrap; }
  .preview-actions form{ margin:0; }

  .preview-switch{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .preview-switch form{ margin:0; }

  /* The name and picture at the top right, which open My profile. */
  .profile-link{
    color:inherit; text-decoration:none; padding:4px 6px 4px 10px;
    border-radius:999px; border:1px solid transparent;
    transition:border-color .15s ease, background .15s ease;
  }
  .profile-link:hover,
  .profile-link:focus-visible,
  .profile-link.is-on{ border-color:var(--line-strong); background:var(--black-elev); }

  /* An avatar: the picture, or the initials when there is none or it fails. */
  .user-avatar{
    display:flex; align-items:center; justify-content:center; position:relative;
    font-family:var(--font-mono); font-size:11px;
  }
  .user-avatar img{ position:absolute; inset:0; }
  .avatar-lg.user-avatar{ font-size:26px; }

  /* The booking bell (FR13), shown only when something is waiting. */
  .booking-bell{ position:relative; padding:9px 11px; }
  .booking-bell .bell-count{
    position:absolute; top:-5px; right:-5px; min-width:17px; height:17px;
    display:flex; align-items:center; justify-content:center; padding:0 4px;
    font-family:var(--font-mono); font-size:9.5px; line-height:1;
    border-radius:999px; background:var(--success); color:var(--black);
  }

  /* Headings and empty blocks used by the module pages. */
  .h3{ font-family:var(--font-display); font-size:18px; font-weight:600; letter-spacing:-.01em; }
  .empty-state{
    border:1px dashed var(--line-strong); border-radius:var(--radius-m);
    padding:36px 26px; text-align:center;
  }
</style>
@stack('styles')
</head>
<body>
@php($viewer = auth()->user())
@php($viewRole = $viewer?->displayRole())
@php($previewing = $viewer?->previewing() ?? false)
<div class="shell">
  <aside class="rail">
    <a href="{{ auth()->check() ? route('home') : route('landing') }}" class="rail-mark" aria-label="DiaHub home">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><path d="M11 12h2"/></svg>
    </a>
    <nav class="rail-nav">
      <a href="{{ auth()->check() ? route('home') : route('landing') }}" class="rail-link {{ request()->routeIs('home') || request()->routeIs('landing') ? 'active' : '' }}" title="Dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        <span>HOME</span>
      </a>
      <a href="{{ route('tutorials.index') }}" class="rail-link {{ request()->routeIs('tutorials.*') ? 'active' : '' }}" title="Tutorial Hub">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M10 9l6 3-6 3z"/></svg>
        <span>LEARN</span>
      </a>
      <a href="{{ route('chat.index') }}" class="rail-link {{ request()->routeIs('chat.*') ? 'active' : '' }}" title="AI Chatbot">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 4h16v12H8l-4 4z"/></svg>
        <span>ASK AI</span>
      </a>
      <a href="{{ route('tutors.index') }}" class="rail-link {{ request()->routeIs('tutors.*') || request()->routeIs('bookings.*') ? 'active' : '' }}" title="Tutor Scheduling">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
        <span>BOOK</span>
      </a>
      <a href="{{ route('simulator.index') }}" class="rail-link {{ request()->routeIs('simulator.*') ? 'active' : '' }}" title="Siteswap Simulator">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 12c2-6 6-6 9 0s7 6 9 0"/></svg>
        <span>SWAP</span>
      </a>
      <a href="{{ route('configurator.index') }}" class="rail-link {{ request()->routeIs('configurator.*') ? 'active' : '' }}" title="3D Configurator">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2l8 4.5v9L12 20l-8-4.5v-9z"/><path d="M12 2v18M4 6.5l8 4.5 8-4.5"/></svg>
        <span>BUILD</span>
      </a>
      <a href="{{ route('diabololist.index') }}" class="rail-link {{ request()->routeIs('diabololist.*') ? 'active' : '' }}" title="Diabololist">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="8" r="3.2"/><path d="M2.5 20c1-3.8 3.6-6 6.5-6s5.5 2.2 6.5 6"/><circle cx="18" cy="8.5" r="2.4"/><path d="M15.8 14.3c2.2.4 3.9 2.3 4.7 5.7"/></svg>
        <span>PLAYERS</span>
      </a>
      <a href="{{ route('records.index') }}" class="rail-link {{ request()->routeIs('records.*') ? 'active' : '' }}" title="Community Records">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 21h8M12 17v4M6 4h12v3a6 6 0 01-12 0V4z"/><path d="M6 6H3v1a4 4 0 004 4M18 6h3v1a4 4 0 01-4 4"/></svg>
        <span>RECORD</span>
      </a>
      {{-- Links follow the previewed role. --}}
      @if ($viewRole === 'tutor')
        @if ($previewing)
          <span class="rail-link is-inert" title="A tutor's requests. Not available while previewing.">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/></svg>
            <span>REQUEST</span>
          </span>
        @else
          <a href="{{ route('requests.index') }}" class="rail-link {{ request()->routeIs('requests.*') ? 'active' : '' }}" title="My requests">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/></svg>
            <span>REQUEST</span>
          </a>
        @endif
      @elseif ($viewRole === 'user')
        {{-- An ordinary account can apply for verified tutor access. --}}
        @if ($previewing)
          <span class="rail-link is-inert" title="A member's tutor application. Not available while previewing.">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 15a4 4 0 100-8 4 4 0 000 8z"/><path d="M8.5 13.5L7 22l5-3 5 3-1.5-8.5"/></svg>
            <span>VERIFY</span>
          </span>
        @else
          <a href="{{ route('tutor-application.create') }}" class="rail-link {{ request()->routeIs('tutor-application.*') ? 'active' : '' }}" title="Become a tutor">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 15a4 4 0 100-8 4 4 0 000 8z"/><path d="M8.5 13.5L7 22l5-3 5 3-1.5-8.5"/></svg>
            <span>VERIFY</span>
          </a>
        @endif
      @endif

      @if ($viewRole === 'admin')
        <a href="{{ route('admin.panel') }}" class="rail-link {{ request()->routeIs('admin.panel') ? 'active' : '' }}" title="Admin Panel">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2l8 3.5v6c0 5-3.4 8.4-8 10.5-4.6-2.1-8-5.5-8-10.5v-6z"/></svg>
          <span>ADMIN</span>
        </a>
      @endif
    </nav>
    <div class="rail-foot">
      @auth
        <form action="{{ route('logout') }}" method="POST">
          @csrf
          <button type="submit" class="rail-link" title="Sign out" style="background:none; border:none;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
          </button>
        </form>
      @else
        <a href="{{ route('login') }}" class="rail-link" title="Sign in">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
        </a>
      @endauth
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="topbar-title">
        <span class="k">@yield('topbar-eyebrow', 'TUTORIAL HUB')</span>
        <span class="v">@yield('topbar-title', 'Tutorial Hub')</span>
      </div>
      <div class="topbar-actions">
        <button class="theme-toggle" type="button" aria-label="Toggle light and dark theme">
          <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/></svg>
          <span class="knob"></span>
        </button>
        <form class="search-pill" method="GET" action="{{ route('tutorials.index') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
          <input type="search" name="q" value="{{ request('q') }}" placeholder="Search DiaHub…">
        </form>
        @auth
          {{-- The booking bell (FR13). --}}
          @php($alerts = \App\Support\BookingAlerts::totalFor($viewer))
          @if ($alerts > 0 && \App\Support\BookingAlerts::showsBell($viewer))
            <a href="{{ \App\Support\BookingAlerts::destinationFor($viewer) }}"
               class="btn btn-ghost btn-sm booking-bell"
               title="{{ $alerts }} booking {{ $alerts === 1 ? 'update' : 'updates' }}"
               aria-label="{{ $alerts }} booking {{ $alerts === 1 ? 'update' : 'updates' }}">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>
              <span class="bell-count">{{ $alerts > 9 ? '9+' : $alerts }}</span>
            </a>
          @endif

          {{-- The name and picture open My profile. --}}
          <a href="{{ route('profile.edit') }}"
             class="profile-link flex items-center gap-10 {{ request()->routeIs('profile.*') ? 'is-on' : '' }}"
             title="Edit your profile" aria-label="Edit your profile">
            <div style="text-align:right; line-height:1.3;">
              <div style="font-size:12.5px; font-weight:500;">{{ auth()->user()->name }}</div>
              <div class="text-faint mono" style="font-size:10.5px;">
                {{ auth()->user()->display_role_label }}@if ($previewing) &middot; preview @endif
              </div>
            </div>
            @include('partials._user-avatar', ['user' => auth()->user(), 'size' => 'sm'])
          </a>
        @else
          <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in</a>
        @endauth
      </div>
    </header>
    <main class="content">

      @include('partials._preview-banner')

      @if (session('status'))
        <div class="card mb-24 flex items-center gap-14" style="border-color:rgba(217,242,107,.35); padding:16px 22px;">
          <span class="badge badge-live badge-dot">Done</span>
          <span class="text-dim" style="font-size:13.5px;">{{ session('status') }}</span>
        </div>
      @endif

      @include('partials._error-summary')

      @yield('content')

    </main>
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
