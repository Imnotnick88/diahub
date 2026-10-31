@extends('layouts.public')

@section('title', 'DiaHub — The Diabolo Platform')

@push('styles')
<style>
  body{ overflow-x:hidden; }
  .hero{
    min-height:100vh; position:relative;
    display:flex; flex-direction:column; justify-content:center;
    padding:0 48px;
    overflow:hidden;
  }
  .hero-ring{
    position:absolute; right:-220px; top:50%; transform:translateY(-50%);
    width:760px; height:760px;
  }
  .hero-ring .r1{ position:absolute; inset:0; }
  .hero-ring .r2{ position:absolute; inset:90px; animation-duration:38s; animation-direction:reverse; }
  .hero-ring .r3{ position:absolute; inset:180px; animation-duration:18s; }
  .hero-ring .core{
    position:absolute; inset:300px; border-radius:50%;
    background:var(--grad-metal); filter:blur(0.3px);
    box-shadow:0 0 120px rgba(255,255,255,.08);
  }
  .hero-content{ position:relative; z-index:2; max-width:760px; }
  .hero-content .display-1{ margin-top:22px; }
  .hero-content .sub{ font-size:17px; color:var(--white-dim); max-width:520px; margin-top:24px; line-height:1.6; }
  .hero-actions{ display:flex; gap:16px; margin-top:44px; align-items:center; flex-wrap:wrap; }
  .scroll-cue{ position:absolute; bottom:40px; left:48px; display:flex; align-items:center; gap:10px; font-family:var(--font-mono); font-size:11px; color:var(--white-faint); letter-spacing:.1em; text-transform:uppercase; }
  .scroll-cue .line{ width:1px; height:34px; background:var(--line-strong); position:relative; overflow:hidden; }
  .scroll-cue .line::after{ content:""; position:absolute; top:-34px; left:0; width:1px; height:34px; background:var(--silver-1); animation:fall 2.4s ease-in-out infinite; }
  @keyframes fall{ to{ top:34px; } }

  .marquee{ border-top:1px solid var(--line); border-bottom:1px solid var(--line); padding:22px 0; overflow:hidden; white-space:nowrap; }
  .marquee-track{ display:inline-block; animation:scroll 32s linear infinite; font-family:var(--font-mono); font-size:13px; letter-spacing:.08em; color:var(--white-faint); }
  .marquee-track span{ margin:0 26px; }
  @keyframes scroll{ from{ transform:translateX(0); } to{ transform:translateX(-50%); } }

  .section{ padding:120px 48px; max-width:1400px; margin:0 auto; }
  .section-head{ display:flex; justify-content:space-between; align-items:flex-end; gap:24px; margin-bottom:56px; flex-wrap:wrap; }
  .section-head p{ max-width:400px; color:var(--white-dim); font-size:14.5px; }

  .module-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:1px; background:var(--line); border:1px solid var(--line); }
  .module-card{
    background:var(--black); padding:38px 30px; min-height:260px;
    display:flex; flex-direction:column; justify-content:space-between;
    transition:background .25s ease;
    position:relative;
  }
  .module-card:hover{ background:var(--black-card); }
  .module-card .idx{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); display:flex; justify-content:space-between; align-items:center; gap:10px; }
  .module-card svg{ width:30px; height:30px; margin:20px 0 26px; }
  .module-card h3{ font-family:var(--font-display); font-size:19px; font-weight:600; margin-bottom:10px; }
  .module-card p{ color:var(--white-dim); font-size:13px; line-height:1.6; }
  .module-card .go{ margin-top:22px; font-family:var(--font-mono); font-size:11px; color:var(--white-faint); display:flex; align-items:center; gap:8px; }
  .module-card:hover .go{ color:var(--white); }
  .module-card .go svg{ width:12px; height:12px; margin:0; transition:transform .2s ease; }
  .module-card:hover .go svg{ transform:translateX(4px); }

  /* A module still being built is shown, but is visibly not a link. */
  .module-card.is-planned{ cursor:default; }
  .module-card.is-planned:hover{ background:var(--black); }
  .module-card.is-planned h3,
  .module-card.is-planned svg{ color:var(--white-faint); }
  .module-card.is-planned .go{ color:var(--white-faint); }

  .stat-row{ display:grid; grid-template-columns:repeat(4,1fr); border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
  .stat-row div{ padding:36px 30px; border-right:1px solid var(--line); }
  .stat-row div:last-child{ border-right:none; }
  .stat-row .num{ font-family:var(--font-display); font-size:44px; font-weight:600; }
  .stat-row .label{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); text-transform:uppercase; letter-spacing:.08em; margin-top:8px; }

  @media(max-width:980px){
    .hero{ padding:0 22px; }
    .hero-ring{ display:none; }
    .scroll-cue{ left:22px; }
    .section{ padding:80px 22px; }
    .module-grid{ grid-template-columns:1fr; }
    .stat-row{ grid-template-columns:repeat(2,1fr); }
  }
</style>
@endpush

@section('content')

<section class="hero">
  <div class="hero-ring" aria-hidden="true">
    <div class="spin-ring r1" style="width:100%;height:100%;"></div>
    <div class="spin-ring r2" style="width:auto;height:auto;"></div>
    <div class="spin-ring r3" style="width:auto;height:auto;"></div>
    <div class="core"></div>
  </div>
  <div class="hero-content">
    <div class="eyebrow">FYP 2026 &middot; Sam Wei Li &middot; Faculty of Computing &amp; IT</div>
    <h1 class="display-1">Everything<br>diabolo,<br>one platform.</h1>
    <p class="sub">
      DiaHub centralises tutorials, tutor booking, an AI coach, a siteswap
      simulator, a 3D equipment configurator and a player directory &mdash;
      replacing a scattered mess of social pages with one dedicated home
      for the sport.
    </p>
    <div class="hero-actions">
      <a href="{{ route('tutorials.index') }}" class="btn btn-primary">Browse tutorials
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
      <a href="{{ route('login') }}" class="btn btn-ghost">Sign in</a>
    </div>
  </div>
  <div class="scroll-cue"><div class="line"></div>Scroll</div>
</section>

<div class="marquee">
  <div class="marquee-track" aria-hidden="true">
    @for ($pass = 0; $pass < 2; $pass++)
      @foreach ($modules as $module)
        @continue($module['admin'])
        <span>{{ Str::upper($module['name']) }}</span><span>&middot;</span>
      @endforeach
    @endfor
  </div>
</div>

<section class="stat-row">
  <div>
    <div class="num">{{ number_format($tutorialCount) }}</div>
    <div class="label">Tutorials in the library</div>
  </div>
  <div>
    <div class="num">{{ $moduleCount }}</div>
    <div class="label">Core modules</div>
  </div>
  <div>
    <div class="num">{{ $roleCount }}</div>
    <div class="label">Account roles</div>
  </div>
  <div>
    <div class="num">1</div>
    <div class="label">Unified login</div>
  </div>
</section>

<section class="section" id="modules">
  <div class="section-head">
    <div>
      <div class="eyebrow">Product surface</div>
      <h2 class="display-2" style="margin-top:14px;">Eight modules.<br>One coherent system.</h2>
    </div>
    <p>
      Every screen shares the same identity, so switching from booking a
      tutor to customising a diabolo never feels like leaving the platform.
      Modules marked <em>in development</em> are part of the same design
      and are being built in turn.
    </p>
  </div>

  <div class="module-grid">
    @foreach ($modules as $module)
      @continue($module['admin'])

      @if ($module['route'] !== null)
        <a class="module-card" href="{{ route($module['route']) }}">
          @include('home._module-card', ['module' => $module, 'isBuilt' => true])
        </a>
      @else
        <div class="module-card is-planned">
          @include('home._module-card', ['module' => $module, 'isBuilt' => false])
        </div>
      @endif
    @endforeach
  </div>
</section>

<section class="section" id="platform" style="padding-top:0;">
  <div class="card" style="padding:60px; display:flex; justify-content:space-between; align-items:center; gap:40px; flex-wrap:wrap;">
    <div style="max-width:480px;">
      <div class="eyebrow">Accounts</div>
      <h2 class="display-2" style="margin-top:14px;">One account.<br>Three roles.</h2>
      <p class="text-dim mt-16">
        Members, verified tutors and administrators share a single,
        role-aware entry point built on Firebase Authentication. Tutor
        access is never self-granted: evidence of teaching experience is
        reviewed by an administrator before the role is given.
      </p>
    </div>
    <div class="flex gap-10" style="flex-wrap:wrap;">
      <a href="{{ route('register') }}" class="btn btn-primary">Create an account
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
      <a href="{{ route('login') }}" class="btn btn-ghost">Sign in</a>
    </div>
  </div>
</section>

@endsection
