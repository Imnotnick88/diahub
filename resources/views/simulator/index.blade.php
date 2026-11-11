@extends('layouts.app')

@section('title', 'Siteswap Simulator — DiaHub')
@section('topbar-eyebrow', 'SITESWAP SIMULATOR')
@section('topbar-title', 'Siteswap Simulator')

@push('styles')
<style>
  [hidden]{ display:none !important; }

  .sim-stage{ position:relative; border-radius:var(--radius-m); overflow:hidden;
              background:var(--black-soft); border:1px solid var(--line); }
  /* Tall enough for a long string. */
  .sim-stage canvas{ display:block; width:100%; height:clamp(400px, 70vh, 600px); }
  .sim-beat{ position:absolute; top:14px; left:16px; font-family:var(--font-mono);
             font-size:11px; color:var(--white-faint); letter-spacing:.08em; }

  .sim-controls{ display:flex; align-items:center; gap:16px; flex-wrap:wrap;
                 padding-top:18px; margin-top:18px; border-top:1px solid var(--line); }
  .sim-controls .group{ display:flex; align-items:center; gap:10px; }
  .sim-controls label{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint);
                       text-transform:uppercase; letter-spacing:.06em; }
  .sim-controls input[type="range"]{ width:120px; accent-color:var(--silver-2); }
  .sim-speed{ font-family:var(--font-mono); font-size:12px; min-width:42px; }
  /* The hint gets its own line so the controls fit on narrow screens. */
  .sim-hint{ flex-basis:100%; }
  .sim-faulty{ border:1px solid var(--danger); border-radius:var(--radius-m);
               background:rgba(255,107,87,.06); padding:14px 16px; }
  .sim-faulty-head{ display:flex; align-items:center; gap:8px; color:var(--danger);
                    font-size:13px; margin:0 0 10px; }
  .sim-faulty-head svg{ width:16px; height:16px; flex:none; }
  .sim-spell{ font-family:var(--font-mono); font-size:22px; letter-spacing:.14em;
              margin:0 0 10px; color:var(--white); }
  .sim-spell .at-fault{ background:rgba(255,107,87,.30); border-radius:3px;
                        padding:1px 2px; color:var(--danger); font-weight:600; }
  .sim-faults{ margin:0; padding-left:18px; font-size:12.5px; color:var(--white-dim);
               line-height:1.55; }
  .sim-faults li + li{ margin-top:4px; }
  .sim-controls input[type="color"]{ width:34px; height:26px; padding:0; cursor:pointer;
                                     border:1px solid var(--line); border-radius:6px;
                                     background:transparent; }
  .sim-controls input[type="color"]::-webkit-color-swatch-wrapper{ padding:2px; }
  .sim-controls input[type="color"]::-webkit-color-swatch{ border:0; border-radius:4px; }
  .sim-controls input[type="color"][disabled]{ cursor:default; opacity:.5; }
  .sim-modes{ display:flex; border:1px solid var(--line); border-radius:6px; overflow:hidden; }
  .sim-mode{ font-family:var(--font-mono); font-size:11px; letter-spacing:.06em;
             text-transform:uppercase; padding:5px 11px; background:transparent;
             color:var(--white-faint); border:0; cursor:pointer; }
  .sim-mode + .sim-mode{ border-left:1px solid var(--line); }
  .sim-mode:hover:not([disabled]){ color:var(--white); }
  .sim-mode[aria-pressed="true"]{ background:var(--line); color:var(--white); }
  .sim-mode[disabled]{ cursor:default; opacity:.5; }

  .pattern-form{ display:flex; gap:10px; flex-wrap:wrap; }
  .pattern-form input{ flex:1; min-width:220px; background:var(--black-soft);
                       border:1px solid var(--line); border-radius:999px;
                       padding:13px 18px; color:var(--white); outline:none;
                       font-family:var(--font-mono); font-size:13.5px; }
  .pattern-form input:focus{ border-color:var(--line-strong); }
  .pattern-form.has-error input{ border-color:var(--danger); background:rgba(255,107,87,.06); }

  .preset{ display:block; padding:12px 0; border-bottom:1px solid var(--line); }
  .preset:last-child{ border-bottom:none; }
  .preset .p{ font-family:var(--font-mono); font-size:13px; color:var(--white); }
  .preset .n{ font-size:12px; color:var(--white-dim); margin-top:3px; }
  .preset .m{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); margin-top:3px; }
  .preset:hover .p{ text-decoration:underline; text-underline-offset:3px; }
  .preset.active .p{ color:var(--success); }

  /* Full-screen mode: the animation fills the screen, with the pattern box above it. */
  .sim-player.is-full{
    position:fixed; inset:0; z-index:1000; margin:0; border-radius:0;
    background:var(--black); padding:16px 20px;
    display:flex; flex-direction:column; gap:12px; overflow:auto;
  }
  .sim-player.is-full .sim-stage{ flex:1; min-height:240px; }
  .sim-player.is-full .sim-stage canvas{ height:100%; }
  .sim-player.is-full .sim-controls{ margin-top:0; padding-top:12px; }
  .sim-player.is-full .sim-hint{ display:none; }
  .fs-bar{ display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
  .fs-bar .pattern-form{ flex:1 1 320px; }
  .fs-bar .pattern-form input{ padding:10px 16px; min-width:160px; }
  .fs-bar select{
    padding:9px 12px; font-size:12.5px; border-radius:999px; max-width:220px;
    border:1px solid var(--line); background:var(--black-soft); color:var(--white);
  }
  .fs-status{ font-family:var(--font-mono); font-size:11.5px; color:var(--white-dim); flex-basis:100%; }
  .fs-status.is-bad{ color:var(--danger); }

  .beat-table{ width:100%; font-family:var(--font-mono); font-size:12px; }
  .beat-table th{ font-size:10px; color:var(--white-faint); text-transform:uppercase;
                  letter-spacing:.06em; text-align:left; padding-bottom:8px; }
  .beat-table td{ padding:5px 0; border-top:1px solid var(--line); }

  /* AI Pattern Coach. */
  .coach-card{ border-color:var(--line-strong); }
  .coach-card textarea{ resize:vertical; min-height:64px; font-size:13px; line-height:1.5; }
  .coach-chips{ display:flex; flex-wrap:wrap; gap:6px; }
  .coach-chip{ font-size:11.5px; padding:6px 11px; border-radius:999px; cursor:pointer;
               border:1px solid var(--line); background:transparent; color:var(--white-dim); }
  .coach-chip:hover:not([disabled]){ color:var(--white); border-color:var(--line-strong); }
  .coach-chip[disabled]{ cursor:default; opacity:.5; }
  .coach-out{ margin-top:14px; padding:12px 14px; border-left:2px solid var(--success);
              font-size:12.5px; line-height:1.65; color:var(--white-dim); white-space:pre-line; }
  .coach-out.is-bad{ border-left-color:var(--danger); color:var(--danger); }
  .coach-source{ display:block; margin-top:8px; font-family:var(--font-mono); font-size:10.5px;
                 color:var(--white-faint); white-space:normal; }
  .coach-item{ padding:12px 0; border-bottom:1px solid var(--line); }
  .coach-item:last-child{ border-bottom:none; }
  .coach-item .top{ display:flex; align-items:center; justify-content:space-between; gap:10px; }
  .coach-item .p{ font-family:var(--font-mono); font-size:15px; letter-spacing:.08em; color:var(--white);
                  overflow-wrap:anywhere; }
  .coach-item .n{ font-size:12.5px; color:var(--white); margin-top:4px; }
  .coach-item .w{ font-size:12px; color:var(--white-dim); margin-top:3px; line-height:1.55; }
  .coach-item .m{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); margin-top:4px; }
  .coach-item .ok{ color:var(--success); }
  .coach-item .p .edge{ color:var(--white-faint); }
  .coach-item .p .gap{ display:inline-block; width:6px; }
  .coach-pager{ display:flex; align-items:center; justify-content:space-between; gap:8px;
                 margin-top:10px; padding-top:12px; border-top:1px solid var(--line); }
  .coach-pager .btn{ min-width:96px; justify-content:center; }
  .coach-pager .btn[hidden]{ display:inline-flex !important; visibility:hidden; }
  .coach-page{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); text-align:center; }
  .coach-more-note{ margin-top:8px; font-size:11.5px; line-height:1.55; color:var(--white-dim); }
  .coach-more-note.is-bad{ color:var(--danger); }
  .coach-item .steps{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-dim); margin-top:4px; }
  .coach-item.is-current .p{ color:var(--success); }

  @media(max-width:1100px){ .sim-main, .sim-side{ grid-column:span 12 !important; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 05</div>
    <h1 class="display-2 mt-12">Siteswap Simulator</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Type a siteswap and watch the pattern before you learn it. Each
      number is how many beats that diabolo stays in the air.
    </p>
  </div>
</div>

<div class="grid grid-12 gap-20">

  <div class="card sim-main" style="grid-column:span 8;">

    <form method="GET" action="{{ route('simulator.index') }}"
          class="pattern-form {{ $problem ? 'has-error' : '' }} mb-24">
      <input type="text" name="pattern" id="pattern" maxlength="40"
             value="{{ $input }}" autocomplete="off" spellcheck="false"
             placeholder="441" aria-label="Siteswap pattern">
      <input type="hidden" name="zoom" id="zoom-carried" value="">
      <input type="hidden" name="mode" id="mode-carried" value="">
      <input type="hidden" name="colour" id="colour-carried" value="">
      <input type="hidden" name="throw" id="throw-carried" value="">
      <button type="submit" class="btn btn-primary">Run pattern</button>
    </form>

    @if ($problem)
      {{-- Text that cannot be read at all. There is nothing to draw. --}}
      <p class="field-error mb-24" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
        <span>{{ $problem }}</span>
      </p>
    @elseif ($faults)
      {{-- A pattern that breaks the rules, shown running anyway. --}}
      <div class="sim-faulty mb-16" role="alert">
        <p class="sim-faulty-head">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
          <span>This is not a valid pattern. It is shown running so that you can see it fail.</span>
        </p>

        <p class="sim-spell" aria-label="The pattern {{ $input }}, with the throws at fault marked">
          @foreach ($characters as $at => $character)
            <span class="{{ ($blame[$at] ?? false) ? 'at-fault' : '' }}"
                  @if ($blame[$at] ?? false) title="Throw {{ $at + 1 }} is part of the problem" @endif
            >{{ $character }}</span>
          @endforeach
        </p>

        <ul class="sim-faults">
          @foreach ($faults as $fault)
            <li>{{ $fault['message'] }}</li>
          @endforeach
        </ul>
      </div>
      <div class="mb-16"><span class="badge">{{ $summary }}</span></div>
    @else
      <div class="mb-16"><span class="badge">{{ $summary }}</span></div>
    @endif

    <div class="sim-player" id="sim-player">

    {{-- Only shown in full-screen mode, so a new pattern can be typed there. --}}
    <div class="fs-bar" id="fs-bar" hidden>
      <form class="pattern-form" id="fs-form" autocomplete="off">
        <input type="text" id="fs-pattern" maxlength="40" value="{{ $input }}" spellcheck="false"
               placeholder="441" aria-label="Siteswap pattern">
        <button type="submit" class="btn btn-primary btn-sm">Run pattern</button>
      </form>
      <select id="fs-presets" aria-label="Patterns to try">
        <option value="">Patterns to try&hellip;</option>
        @foreach ($presets as $preset)
          <option value="{{ $preset['pattern'] }}">{{ $preset['pattern'] }} &middot; {{ $preset['name'] }}</option>
        @endforeach
      </select>
      <span class="fs-status" id="fs-status" role="status" aria-live="polite">{{ $summary }}</span>
    </div>

    <div class="sim-stage">
      <canvas id="sim-canvas" role="img"
              aria-label="Animation of the siteswap pattern {{ $input }}"></canvas>
      <div class="sim-beat" id="sim-beat" aria-hidden="true"></div>
    </div>

    <div class="sim-controls">
      <div class="group">
        <button type="button" class="btn btn-primary btn-sm" id="sim-play" @disabled($problem !== null)>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="sim-play-icon"><path d="M6 4h3v16H6zM15 4h3v16h-3z"/></svg>
          <span id="sim-play-label">Pause</span>
        </button>
        <button type="button" class="btn btn-ghost btn-sm" id="sim-restart" @disabled($problem !== null)>Restart</button>
        <button type="button" class="btn btn-ghost btn-sm" id="sim-full" aria-pressed="false"
                title="Fill the screen with the animation (Esc to leave)" @disabled($problem !== null)>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
          <span id="sim-full-label">Full screen</span>
        </button>
      </div>

      <div class="group">
        <label for="sim-speed">Speed</label>
        <input type="range" id="sim-speed" min="25" max="200" step="5" value="100" @disabled($problem !== null)>
        <span class="sim-speed" id="sim-speed-label">1.00x</span>
      </div>

      <div class="group">
        <label id="sim-mode-label">Mode</label>
        <div class="sim-modes" role="group" aria-labelledby="sim-mode-label">
          <button type="button" class="sim-mode" data-mode="low"
                  title="Longer on the string, so one or two sit in the V at once"
                  @disabled($problem !== null)>Low</button>
          <button type="button" class="sim-mode" data-mode="high"
                  title="Thrown again almost at once, so the V holds none or one"
                  @disabled($problem !== null)>High</button>
        </div>
      </div>

      <div class="group">
        <label for="sim-throw">Throw</label>
        <input type="range" id="sim-throw" min="40" max="160" step="5" value="100"
               title="How high the throws go, without changing the pattern"
               @disabled($problem !== null)>
        <span class="sim-speed" id="sim-throw-label">100%</span>
      </div>

      <div class="group">
        <label for="sim-colour">Colour</label>
        <input type="color" id="sim-colour" value="#19D3EE"
               title="The colour of your diabolos" @disabled($problem !== null)>
      </div>

      <div class="group">
        <label for="sim-zoom">Zoom</label>
        <input type="range" id="sim-zoom" min="25" max="500" step="1" value="100"
               @disabled($problem !== null)>
        <span class="sim-speed" id="sim-zoom-label">100%</span>
        <button type="button" class="btn btn-ghost btn-sm" id="sim-fit"
                title="Zoom out until the tallest throw fits"
                @disabled($problem !== null)>Fit</button>
      </div>

      <span class="text-faint mono sim-hint" style="font-size:10.5px;">
        space to play or pause &middot; arrows for speed &middot;
        + and &minus; to zoom &middot; F to fit &middot; M for mode &middot; R to restart
        &middot; double-click the animation for full screen
      </span>
    </div>

    </div>{{-- .sim-player --}}
  </div>

  <div class="flex-col gap-20 sim-side" style="grid-column:span 4;">

    {{-- AI Pattern Coach: Gemini suggests, DiaHub's siteswap rules check every pattern. --}}
    <div class="card coach-card" id="coach">
      <div class="flex items-center gap-10 mb-16">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4z"/></svg>
        <div class="eyebrow" style="margin:0;">AI Pattern Coach</div>
      </div>
      <p class="text-dim" style="font-size:12.5px; line-height:1.7;">
        Ask for a pattern in your own words, or ask what the one on screen means.
      </p>

      @auth
        <form class="mt-14" id="coach-form" autocomplete="off">
          <div class="field" style="margin:0;">
            <label for="coach-question">What would you like?</label>
            <textarea id="coach-question" rows="2" maxlength="300"
                      placeholder="e.g. a long pattern for 4 diabolos"></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block mt-8" id="coach-go">
            <span data-label>Ask the coach</span>
          </button>
        </form>

        <div class="coach-chips mt-12">
          @foreach ($coachExamples as $example)
            <button type="button" class="coach-chip" data-ask="{{ $example }}">{{ $example }}</button>
          @endforeach
        </div>

        <div class="coach-out" id="coach-out" role="status" aria-live="polite" hidden></div>
        <div id="coach-list"></div>
        <div class="coach-pager" id="coach-pager" hidden>
          <button type="button" class="btn btn-ghost btn-sm" id="coach-prev">&lsaquo; Previous</button>
          <span class="coach-page" id="coach-page" aria-live="polite"></span>
          <button type="button" class="btn btn-ghost btn-sm" id="coach-next"><span data-label>Next &rsaquo;</span></button>
        </div>
        <p class="coach-more-note" id="coach-more-note" role="status" aria-live="polite" hidden></p>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-block mt-14">Sign in to ask the coach</a>
      @endauth

      <p class="text-faint mt-14" style="font-size:11px; line-height:1.6;">
        Every pattern is given as a routine that starts and finishes on the
        basic cascade (4 for four diabolos), with the throws in and out worked
        out for you. Each one is checked against the two siteswap rules before
        it is shown, so only patterns that really work reach the simulator.
      </p>
    </div>

    <div class="card">
      <div class="eyebrow">Patterns to try</div>
      <div class="mt-16">
        @foreach ($presets as $preset)
          <a class="preset {{ $preset['pattern'] === $input ? 'active' : '' }}"
             href="{{ route('simulator.index', ['pattern' => $preset['pattern']]) }}">
            <span class="p">{{ $preset['pattern'] }}</span>
            <span class="n">{{ $preset['name'] }}</span>
            <span class="m">{{ $preset['diabolos'] }} diabolos &middot; {{ $preset['period'] }} {{ Str::plural('beat', $preset['period']) }} &middot; {{ $preset['level'] }}</span>
          </a>
        @endforeach
      </div>
    </div>

    <div class="card">
      <div class="eyebrow">How to write one</div>
      <p class="text-dim mt-12" style="font-size:12.5px; line-height:1.8;">
        Each number is one throw, and its value is how many beats that
        diabolo stays in the air. A bigger number is a higher throw. A
        <span class="mono">0</span> means no throw at all on that beat,
        which is the gap a pirouette fits into.
      </p>
      <div class="string-divider mt-16 mb-16"></div>
      <p class="text-faint" style="font-size:12px; line-height:1.8;">
        A pattern only works if the throws average to a whole number,
        which is how many diabolos it uses, and if no two diabolos would
        land on the same beat.
      </p>
    </div>

    @if (! $problem && $pattern)
      <div class="card">
        <div class="eyebrow">Beat by beat</div>
        <table class="beat-table mt-16">
          <thead>
            <tr><th>Beat</th><th>Throw</th><th>Comes down on</th></tr>
          </thead>
          <tbody>
            @foreach ($pattern['heights'] as $beat => $height)
              <tr>
                <td class="text-faint">{{ $beat + 1 }}</td>
                <td>{{ $height }}</td>
                <td class="text-faint">
                  @if ($height === 0)
                    nothing thrown
                  @else
                    beat {{ $landings[$beat] }}
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

  </div>
</div>

@endsection

@push('scripts')
@if (! $problem && $pattern)
<script id="sim-pattern" type="application/json">@json($pattern)</script>
<script>
(function () {
  var source = document.getElementById('sim-pattern');
  var canvas = document.getElementById('sim-canvas');
  if (!source || !canvas || !canvas.getContext) { return; }

  var pattern = JSON.parse(source.textContent);
  var ctx = canvas.getContext('2d');

  // The model: each diabolo goes from the left tip, over the top to the right tip, then
  // down and back up the string's V to the left tip.


  // Mode settings:
  //  - contact: beats a diabolo rides the string, the same for every throw
  //  - drop: how far the V hangs below the tips, as a fraction of their spacing
  //  - rise: throw height; high mode's is a multiple of low mode's
  var LOW_RISE = 0.32;
  // High mode throws twice as high as low mode.
  var HIGH_MULTIPLE = 2;

  var MODES = {
    low: { contact: 1.6, drop: 1.05, rise: LOW_RISE, label: 'Low' },
    high: { contact: 0.35, drop: 0.45, rise: LOW_RISE * HIGH_MULTIPLE, label: 'High' }
  };

  var DEFAULT_MODE = 'low';

  // How flat the bottom of a loaded string is.
  var STRING_SHAPE = 3;

  // Maximum share of the shortest throw's beat spent on the string.
  var MAX_CONTACT = 0.75;

  // How far a stick tip moves when pumping, as a fraction of stick spacing.
  var PUMP = 0.055;

  // The colour of the diabolo shells, which the viewer may change.
  var DEFAULT_COLOUR = '#19D3EE';

  // How far the throw height may be nudged from what the mode gives.
  var THROW_MIN = 40;
  var THROW_MAX = 160;

  // The throw every other throw is measured against.
  var REFERENCE_THROW = 3;

  // How far the zoom control may travel.
  var ZOOM_MIN = 25;
  var ZOOM_MAX = 500;

  // The zoom the simulator opens at.
  var DEFAULT_ZOOM = 100;

  // 100% on the control draws the scene at 35% of its full size, which fits the canvas.
  var ZOOM_SCALE = 0.35;

  /** How far a throw of this number rises above the stick tips. */
  function riseFor(height) {
    var against = height / REFERENCE_THROW;

    return Math.max(geo.riseUnit * against * against, geo.minRise);
  }

  /** How long a throw of this number stays in the air, in beats. */
  function flightTime(height) {
    return Math.max(0.2, height - geo.contact);
  }

  // How long a diabolo rides the string before being thrown again.
  var DWELL = 0.24;

  var playing = true;
  var speed = 1;
  var zoom = DEFAULT_ZOOM / 100 * ZOOM_SCALE;
  var mode = DEFAULT_MODE;
  var shellColour = DEFAULT_COLOUR;
  var throwScale = 1;
  var beat = 0;
  var last = null;

  var geo = {};

  function measure() {
    var ratio = window.devicePixelRatio || 1;
    var width = canvas.clientWidth;
    var height = canvas.clientHeight;

    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

    geo.w = width;
    geo.h = height;
    geo.centreX = width / 2;

    // Zoom scales the whole scene evenly.
    geo.separation = Math.min(width * 0.38, height * 0.57) * zoom;
    geo.tipGap = geo.separation / 2;

    // Scaled with everything else.
    geo.radius = Math.max(3, Math.min(48, geo.separation / 10));
    geo.stickLength = geo.separation * 0.42;

    // 1s are scaled up, or they would be a flat line.
    geo.minRise = geo.radius * 0.8;

    // One gravity for every throw and every pattern.
    geo.riseUnit = height * MODES[mode].rise * zoom * throwScale;

    // One contact time for the whole pattern, so every diabolo crosses at the same speed.
    var shortest = pattern.maxHeight;
    for (var k = 0; k < pattern.heights.length; k++) {
      if (pattern.heights[k] > 0) { shortest = Math.min(shortest, pattern.heights[k]); }
    }
    geo.contact = Math.min(MODES[mode].contact, shortest * MAX_CONTACT);

    // Centre the drawing by the pattern's real height.
    var drop = Math.min(geo.separation * MODES[mode].drop, height * 0.65);
    var riseMax = riseFor(pattern.maxHeight);

    // The lower limit keeps the sticks off the top edge.
    geo.tipY = Math.max(height * 0.26,
                        Math.min(Math.min(height * 0.80, height - drop - geo.radius),
                                 height / 2 + (riseMax - drop) / 2));

    // The three fixed points of the circuit.
    geo.restY = geo.tipY;
    geo.drop = drop;
    settleTips(0);

    // Arc-length table along the string for even-speed travel.
    geo.alongString = measureString();
    geo.stringLength = geo.alongString[geo.alongString.length - 1];
  }

  function colour(name, fallback) {
    var value = getComputedStyle(document.documentElement).getPropertyValue(name);
    return value && value.trim() ? value.trim() : fallback;
  }

  // Where things are

  // Which diabolo is which
  function buildLanes() {
    var period = pattern.period;
    var warm = period * 12;           // long enough for the assignment to settle
    var window = period * 12;
    var span = warm + window * 3;

    var arrivals = {};
    var ids = new Array(span);
    var next = 0;

    for (var i = 0; i < span; i++) {
      var height = pattern.heights[i % period];

      // A 0 means nothing is thrown on this beat, so no diabolo is involved at all.
      if (height === 0) { ids[i] = -1; continue; }

      var id = Object.prototype.hasOwnProperty.call(arrivals, i) ? arrivals[i] : next++;
      ids[i] = id;
      arrivals[i + height] = id;
    }

    // Beats until the same diabolos come round again in the same order.
    var repeat = period;
    for (; repeat <= period * 12; repeat += period) {
      var same = true;
      for (var j = warm; j < warm + window; j++) {
        if (ids[j] !== ids[j + repeat]) { same = false; break; }
      }
      if (same) { break; }
    }

    // Relabel as 0, 1, 2 ... in order of first appearance.
    var seen = {};
    var count = 0;
    var table = new Array(repeat);

    for (var k = 0; k < repeat; k++) {
      var raw = ids[warm + k];

      if (raw === -1) { table[k] = -1; continue; }

      if (!Object.prototype.hasOwnProperty.call(seen, raw)) { seen[raw] = count++; }
      table[k] = seen[raw];
    }

    return { warm: warm, repeat: repeat, table: table, count: count };
  }

  var lanes = buildLanes();

  function laneOf(beatIndex) {
    var offset = beatIndex - lanes.warm;
    var index = ((offset % lanes.repeat) + lanes.repeat) % lanes.repeat;

    return lanes.table[index];
  }

  /**
   * A point on the way back along the string, from the right tip to the left.
   *
   * @param  v  0 at the right tip, 1 back at the left tip
   */
  /** How many points the arc-length table is built from. */
  var STRING_STEPS = 96;

  /**
   * Cumulative distance along the string, sampled evenly in w.
   *
   * @return  list of STRING_STEPS + 1 distances, starting at 0
   */
  function measureString() {
    var table = [0];
    var last = pointOnString(0);

    for (var i = 1; i <= STRING_STEPS; i++) {
      var here = pointOnString(i / STRING_STEPS);
      table.push(table[i - 1] + Math.hypot(here.x - last.x, here.y - last.y));
      last = here;
    }

    return table;
  }

  /**
   * The w that lies a given fraction of the way ALONG the string.
   *
   * @param  part  0 at the right tip, 1 at the left tip
   */
  function evenlyAlong(part) {
    var table = geo.alongString;
    var want = Math.max(0, Math.min(1, part)) * table[table.length - 1];
    var i = 1;

    while (i < table.length - 1 && table[i] < want) { i++; }

    var span = table[i] - table[i - 1];
    var into = span > 0 ? (want - table[i - 1]) / span : 0;

    return (i - 1 + into) / STRING_STEPS;
  }

  /**
   * A point along the string itself.
   *
   * @param  w  0 at the right tip, 0.5 at the bottom, 1 at the left tip
   */
  function pointOnString(w) {
    var across = Math.max(0, Math.min(1, w));
    var sag = 1 - Math.pow(Math.abs(2 * across - 1), STRING_SHAPE);

    return {
      x: geo.rightTip.x + (geo.leftTip.x - geo.rightTip.x) * across,
      y: geo.tipY + (geo.vertex.y - geo.tipY) * sag
    };
  }

  /**
   * Stop diabolos riding the string from passing through one another.
   *
   * @param  riders  {w} in no particular order, rewritten in place
   */
  function queueOnString(riders, fliers) {
    if (riders.length === 0) { return; }


    // How much string each one claims.
    var clearance = Math.min(
      Math.max(geo.radius * 2.2, geo.separation * 1.2 / riders.length),
      geo.separation * 0.95 / Math.max(1, riders.length - 1)
    );

    // Diabolos in the air are obstacles, not neighbours.
    var airborne = geo.radius * 3;
    var scale = Math.max(1, geo.stringLength);

    // Each pass eases apart anything too close.
    riders.sort(function (a, b) { return a.landed - b.landed; });

    // Keep the order by holding each one behind the one in front.
    for (var i = 1; i < riders.length; i++) {
      riders[i].w = Math.min(riders[i].w, riders[i - 1].w);
    }

    for (var pass = 0; pass < 30; pass++) {
      var settled = true;

      for (var j = 1; j < riders.length; j++) {
        var ahead = riders[j - 1];
        var behind = riders[j];
        var missing = clearance - gapFrom(placeAt(ahead.w), behind.w);

        if (missing <= 0.01) { continue; }

        var step = missing / scale / 2;
        ahead.w = Math.min(1, ahead.w + step);
        behind.w = Math.max(0, behind.w - step);
        settled = false;
      }

      for (var r = 0; r < riders.length; r++) {
        for (var f = 0; f < fliers.length; f++) {
          if (giveWay(riders[r], fliers[f], airborne, scale)) { settled = false; }
        }
      }

      if (settled) { break; }
    }
  }

  /**
   * Shift one rider clear of something in the air above it.
   *
   * @return  whether it had to move at all
   */
  function giveWay(rider, flier, clearance, scale) {
    var missing = clearance - gapFrom(flier, rider.w);

    if (missing <= 0.01) { return false; }

    var step = missing / scale;
    var back = Math.max(0, rider.w - step);
    var on = Math.min(1, rider.w + step);

    rider.w = gapFrom(flier, back) > gapFrom(flier, on) ? back : on;

    return true;
  }

  /**
   * Where a diabolo that is this far along the string sits.
   *
   * @param  along  0 at the right tip, 1 at the left tip, by distance
   */
  function placeAt(along) {
    return pointOnString(evenlyAlong(along));
  }

  function gapFrom(point, along) {
    var other = placeAt(along);

    return Math.hypot(point.x - other.x, point.y - other.y);
  }

  function stickTip(side) {
    return side > 0 ? geo.rightTip : geo.leftTip;
  }

  /**
   * Put the stick tips where they are on this beat.
   *
   * @param  when  the beat being drawn
   */
  function settleTips(when) {
    var lift = Math.sin(Math.PI * 2 * when) * geo.separation * PUMP;

    geo.leftTip = { x: geo.centreX - geo.tipGap, y: geo.restY - lift };
    geo.rightTip = { x: geo.centreX + geo.tipGap, y: geo.restY + lift };

    // The string's lowest point follows the pair's middle.
    geo.tipY = (geo.leftTip.y + geo.rightTip.y) / 2;
    geo.vertex = { x: geo.centreX, y: geo.tipY + geo.drop };
  }

  function diabolosAt(time) {
    var out = [];
    var start = Math.floor(time);

    settleTips(time);

    for (var back = 0; back <= pattern.maxHeight; back++) {
      var thrownOn = start - back;
      var index = ((thrownOn % pattern.period) + pattern.period) % pattern.period;
      var height = pattern.heights[index];

      if (height === 0) { continue; }

      var elapsed = time - thrownOn;

      // Half open, so a landing is not counted twice.
      if (elapsed < 0 || elapsed >= height) { continue; }

      // Over the top from left tip to right tip, then back underneath.
      var flight = flightTime(height);
      var x = 0, y = 0, w = null, landed = 0, airborne;

      if (elapsed <= flight) {
        var u = elapsed / flight;
        x = geo.leftTip.x + (geo.rightTip.x - geo.leftTip.x) * u;

        // Free fall, both ways.
        y = geo.leftTip.y + (geo.rightTip.y - geo.leftTip.y) * u
            - riseFor(height) * 4 * u * (1 - u);
        airborne = true;
      } else {
        var v = (elapsed - flight) / Math.max(0.0001, height - flight);
        // An even rate across.
        w = v;
        landed = thrownOn + flight;
        airborne = false;
      }

      out.push({
        x: x,
        y: y,
        w: w,
        landed: landed,
        spin: elapsed * 11,
        flying: airborne,
        lane: laneOf(thrownOn)
      });

    }

    // Everything in the air already knows where it is.
    var riders = out.filter(function (d) { return ! d.flying; });
    var fliers = out.filter(function (d) { return d.flying; });

    queueOnString(riders, fliers);

    riders.forEach(function (d) {
      var point = placeAt(d.w);
      d.x = point.x;
      d.y = point.y;
    });

    return out;
  }

  // Drawing

  /** A stick: a thin rod from tip to handle, bright at the tip. */
  function drawStick(side) {
    var tip = stickTip(side);
    var angle = side > 0 ? 0.62 : Math.PI - 0.62;
    var midX = tip.x + Math.cos(angle) * geo.stickLength * 0.45;
    var midY = tip.y + Math.sin(angle) * geo.stickLength * 0.45;
    var endX = tip.x + Math.cos(angle) * geo.stickLength;
    var endY = tip.y + Math.sin(angle) * geo.stickLength;

    ctx.lineCap = 'round';

    ctx.strokeStyle = colour('--white', '#F7F7F5');
    ctx.lineWidth = 3.2;
    ctx.beginPath();
    ctx.moveTo(tip.x, tip.y);
    ctx.lineTo(midX, midY);
    ctx.stroke();

    ctx.strokeStyle = colour('--white-faint', '#77766F');
    ctx.lineWidth = 2.6;
    ctx.beginPath();
    ctx.moveTo(midX, midY);
    ctx.lineTo(endX, endY);
    ctx.stroke();

    return tip;
  }

  /** The string: a V between the two stick tips. */
  /**
   * The string, bent around whatever is sitting in it.
   *
   * @param  live  everything on screen this frame
   */
  function drawString(live) {
    var resting = live.filter(function (d) { return ! d.flying; })
                      .sort(function (a, b) { return b.w - a.w; });

    ctx.strokeStyle = colour('--success', '#D9F26B');
    ctx.lineWidth = 1.8;
    ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(geo.leftTip.x, geo.leftTip.y);

    if (resting.length === 0) {
      // Empty string: a slight sag.
      ctx.lineTo(geo.vertex.x, geo.tipY + (geo.vertex.y - geo.tipY) * 0.35);
    } else {
      // From the left tip back round to the right tip.
      resting.forEach(function (d) { ctx.lineTo(d.x, d.y); });
    }

    ctx.lineTo(geo.rightTip.x, geo.rightTip.y);
    ctx.stroke();
  }

  /** A diabolo seen end on: a disc with the axle at its centre. */
  function drawDiabolo(d) {
    var r = geo.radius;

    ctx.fillStyle = shellColour;
    ctx.beginPath();
    ctx.arc(d.x, d.y, r, 0, Math.PI * 2);
    ctx.fill();

    // Ring and mark in the contrasting theme colour (--white).
    var ink = colour('--white', '#F7F7F5');

    ctx.strokeStyle = ink;
    ctx.lineWidth = Math.max(1.2, r * 0.07);
    ctx.beginPath();
    ctx.arc(d.x, d.y, r, 0, Math.PI * 2);
    ctx.stroke();

    // Axle with a turning mark to show the spin.
    ctx.fillStyle = ink;
    ctx.beginPath();
    ctx.arc(d.x, d.y, r * 0.22, 0, Math.PI * 2);
    ctx.fill();

    ctx.strokeStyle = ink;
    ctx.lineWidth = Math.max(1.4, r * 0.08);
    ctx.beginPath();
    ctx.moveTo(d.x, d.y);
    ctx.lineTo(d.x + Math.cos(d.spin) * r * 0.74, d.y + Math.sin(d.spin) * r * 0.74);
    ctx.stroke();
  }

  function draw() {
    ctx.clearRect(0, 0, geo.w, geo.h);

    // Work out positions first, as the string is drawn through the diabolos.
    var live = diabolosAt(beat);

    drawStick(-1);
    drawStick(1);
    drawString(live);

    live.forEach(drawDiabolo);

    var current = ((Math.floor(beat) % pattern.period) + pattern.period) % pattern.period;
    document.getElementById('sim-beat').textContent =
      'BEAT ' + (current + 1) + ' / ' + pattern.period + '  ·  THROW ' + pattern.heights[current];
  }

  function frame(now) {
    if (last === null) { last = now; }
    var delta = (now - last) / 1000;
    last = now;

    // Beats per second at 1.00x.
    if (playing) { beat += delta * 3 * speed; }

    draw();
    window.requestAnimationFrame(frame);
  }

  // Controls (FR09)

  var playButton = document.getElementById('sim-play');
  var playLabel = document.getElementById('sim-play-label');
  var playIcon = document.getElementById('sim-play-icon');
  var speedInput = document.getElementById('sim-speed');
  var speedLabel = document.getElementById('sim-speed-label');
  var zoomInput = document.getElementById('sim-zoom');
  var zoomLabel = document.getElementById('sim-zoom-label');
  var fitButton = document.getElementById('sim-fit');
  var carriedZoom = document.getElementById('zoom-carried');
  var carriedMode = document.getElementById('mode-carried');
  var colourInput = document.getElementById('sim-colour');
  var carriedColour = document.getElementById('colour-carried');
  var throwInput = document.getElementById('sim-throw');
  var throwLabel = document.getElementById('sim-throw-label');
  var carriedThrow = document.getElementById('throw-carried');
  var modeButtons = Array.prototype.slice.call(document.querySelectorAll('.sim-mode'));

  var PAUSE_ICON = 'M6 4h3v16H6zM15 4h3v16h-3z';
  var PLAY_ICON = 'M7 4l12 8-12 8z';

  function setPlaying(next) {
    playing = next;
    playLabel.textContent = playing ? 'Pause' : 'Play';
    playIcon.firstElementChild.setAttribute('d', playing ? PAUSE_ICON : PLAY_ICON);
    playButton.setAttribute('aria-pressed', playing ? 'true' : 'false');
  }

  /** The zoom at which the tallest throw in this pattern just fits. */
  function fittingZoom() {
    // Divide by the throw setting so Fit always gives the same view.
    var wanted = Math.pow(REFERENCE_THROW / pattern.maxHeight, 2) / throwScale * 100 / ZOOM_SCALE;

    return Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Math.round(wanted)));
  }

  /** Switch between the long-contact and short-contact timings. */
  function setMode(next) {
    mode = MODES[next] ? next : DEFAULT_MODE;
    carriedMode.value = mode;

    modeButtons.forEach(function (button) {
      button.setAttribute('aria-pressed', button.dataset.mode === mode ? 'true' : 'false');
    });

    remember('mode', mode);
    measure();
    draw();
  }

  /** Keep a setting in the URL so the view survives reloads and can be shared. */
  function remember(key, value) {
    if (! window.history || ! window.history.replaceState) { return; }

    var address = new URL(window.location.href);
    address.searchParams.set(key, value);
    window.history.replaceState(null, '', address.toString());
  }

  /**
   * Set the colour of the diabolo shells.
   *
   * @param  value  '#rrggbb', with or without the hash
   */
  function setColour(value) {
    var digits = String(value || '').replace('#', '');
    var chosen = /^[0-9a-fA-F]{6}$/.test(digits) ? '#' + digits : DEFAULT_COLOUR;

    shellColour = chosen;
    colourInput.value = chosen;
    carriedColour.value = chosen.slice(1);

    remember('colour', chosen.slice(1));
    draw();
  }

  /** Nudge how high the throws go, without touching the pattern. */
  function setThrow(percent) {
    var clamped = Math.min(THROW_MAX, Math.max(THROW_MIN, Math.round(percent)));

    throwScale = clamped / 100;
    throwInput.value = clamped;
    throwLabel.textContent = clamped + '%';
    carriedThrow.value = clamped;

    remember('throw', clamped);
    measure();
    draw();
  }

  function setZoom(percent) {
    var clamped = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Math.round(percent)));

    zoom = clamped / 100 * ZOOM_SCALE;
    zoomInput.value = clamped;
    zoomLabel.textContent = clamped + '%';
    carriedZoom.value = clamped;

    remember('zoom', clamped);
    measure();
    draw();
  }

  function setSpeed(percent) {
    speed = Math.min(2, Math.max(0.25, percent / 100));
    speedInput.value = Math.round(speed * 100);
    speedLabel.textContent = speed.toFixed(2) + 'x';
  }

  playButton.addEventListener('click', function () { setPlaying(!playing); });
  document.getElementById('sim-restart').addEventListener('click', function () {
    beat = 0;
    setPlaying(true);
  });
  speedInput.addEventListener('input', function () { setSpeed(Number(speedInput.value)); });
  zoomInput.addEventListener('input', function () { setZoom(Number(zoomInput.value)); });
  fitButton.addEventListener('click', function () { setZoom(fittingZoom()); });
  colourInput.addEventListener('input', function () { setColour(colourInput.value); });
  throwInput.addEventListener('input', function () { setThrow(Number(throwInput.value)); });
  modeButtons.forEach(function (button) {
    button.addEventListener('click', function () { setMode(button.dataset.mode); });
  });

  document.addEventListener('keydown', function (event) {
    var tag = (event.target.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') { return; }

    if (event.code === 'Space') { event.preventDefault(); setPlaying(!playing); }
    else if (event.key === 'ArrowRight') { setSpeed(Number(speedInput.value) + 5); }
    else if (event.key === 'ArrowLeft') { setSpeed(Number(speedInput.value) - 5); }
    else if (event.key === 'r' || event.key === 'R') { beat = 0; setPlaying(true); }
    else if (event.key === '+' || event.key === '=') { setZoom(Number(zoomInput.value) + 5); }
    else if (event.key === '-' || event.key === '_') { setZoom(Number(zoomInput.value) - 5); }
    else if (event.key === 'f' || event.key === 'F') { setZoom(fittingZoom()); }
    else if (event.key === 'm' || event.key === 'M') { setMode(mode === 'low' ? 'high' : 'low'); }
  });

  window.addEventListener('resize', function () { measure(); draw(); });

  // Full-screen mode

  var player = document.getElementById('sim-player');
  var fullButton = document.getElementById('sim-full');
  var fullLabel = document.getElementById('sim-full-label');
  var fsBar = document.getElementById('fs-bar');
  var fsForm = document.getElementById('fs-form');
  var fsInput = document.getElementById('fs-pattern');
  var fsPresets = document.getElementById('fs-presets');
  var fsStatus = document.getElementById('fs-status');
  var PATTERN_URL = @json(route('simulator.index'));

  // Set when a pattern is changed in full screen, so the page catches up on leaving.
  var patternChanged = false;

  function nativeFullElement() {
    return document.fullscreenElement || document.webkitFullscreenElement || null;
  }

  function isFull() {
    return player.classList.contains('is-full');
  }

  function showFull(on) {
    player.classList.toggle('is-full', on);
    fsBar.hidden = !on;
    fullLabel.textContent = on ? 'Exit full screen' : 'Full screen';
    fullButton.setAttribute('aria-pressed', on ? 'true' : 'false');
    document.body.style.overflow = on ? 'hidden' : '';

    measure();
    draw();

    if (on) {
      fsInput.focus();
      fsInput.select();
    } else if (patternChanged) {
      // The address already holds the new pattern, so the rest of the page follows it.
      window.location.reload();
    }
  }

  function enterFull() {
    var request = player.requestFullscreen || player.webkitRequestFullscreen;

    // Phones without the Fullscreen API get the same layout, filling the window.
    if (!request) { showFull(true); return; }

    var result = request.call(player);
    if (result && result.catch) { result.catch(function () { showFull(true); }); }
  }

  function leaveFull() {
    if (nativeFullElement()) {
      (document.exitFullscreen || document.webkitExitFullscreen).call(document);
    } else {
      showFull(false);
    }
  }

  function onFullChange() {
    var on = nativeFullElement() === player;
    if (on !== isFull()) { showFull(on); }
  }

  document.addEventListener('fullscreenchange', onFullChange);
  document.addEventListener('webkitfullscreenchange', onFullChange);
  fullButton.addEventListener('click', function () { isFull() ? leaveFull() : enterFull(); });
  canvas.addEventListener('dblclick', function () { isFull() ? leaveFull() : enterFull(); });

  // Esc leaves the window-filling version too.
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && isFull() && !nativeFullElement()) { showFull(false); }
  });

  function setStatus(message, bad) {
    fsStatus.textContent = message;
    fsStatus.classList.toggle('is-bad', !!bad);
    fsForm.classList.toggle('has-error', !!bad);
  }

  /** Ask the server to read a pattern, then swap it in without leaving full screen. */
  function loadPattern(text) {
    text = String(text || '').trim();
    if (!text) { setStatus('Type a pattern first, for example 441.', true); return; }

    setStatus('Reading ' + text + '…', false);

    fetch(PATTERN_URL + '?pattern=' + encodeURIComponent(text), {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (response) {
        if (!response.ok) { throw new Error('HTTP ' + response.status); }
        return response.json();
      })
      .then(function (data) {
        // Unreadable text: keep the current animation and say why.
        if (data.problem || !data.pattern) {
          setStatus(data.problem || 'That pattern cannot be read.', true);
          return;
        }

        pattern = data.pattern;
        lanes = buildLanes();
        beat = 0;
        last = null;
        patternChanged = true;

        fsInput.value = data.input;
        document.getElementById('pattern').value = data.input;
        remember('pattern', data.input);

        measure();
        draw();
        setPlaying(true);

        if (data.faults && data.faults.length) {
          setStatus('Not a valid pattern, shown running so you can see it fail. ' + data.faults[0], true);
        } else {
          setStatus(data.summary || data.input, false);
        }
      })
      .catch(function () {
        setStatus('The pattern could not be loaded. Check the server is running and try again.', true);
      });
  }

  fsForm.addEventListener('submit', function (event) {
    event.preventDefault();
    loadPattern(fsInput.value);
  });

  fsPresets.addEventListener('change', function () {
    if (!fsPresets.value) { return; }
    fsInput.value = fsPresets.value;
    loadPattern(fsPresets.value);
    fsPresets.value = '';
  });

  // A zoom in the address wins, so a reload or a shared link comes back to the same view.
  var address = new URL(window.location.href);
  var asked = Number(address.searchParams.get('zoom'));

  setMode(address.searchParams.get('mode') || DEFAULT_MODE);
  setColour(address.searchParams.get('colour') || DEFAULT_COLOUR);

  var askedThrow = Number(address.searchParams.get('throw'));
  setThrow(isFinite(askedThrow) && askedThrow > 0 ? askedThrow : 100);
  setZoom(isFinite(asked) && asked > 0 ? asked : DEFAULT_ZOOM);
  setSpeed(100);
  setPlaying(true);
  window.requestAnimationFrame(frame);
})();
</script>
@endif

@auth
<script>
// AI Pattern Coach: asks the server, then lists the patterns that passed DiaHub's check.
(function () {
  var form = document.getElementById('coach-form');
  if (!form) { return; }

  var COACH_URL = @json(route('simulator.coach'));
  var CURRENT = @json($input);
  var STORE_KEY = 'diahub.patternCoach';

  var question = document.getElementById('coach-question');
  var button = document.getElementById('coach-go');
  var label = button.querySelector('[data-label]');
  var out = document.getElementById('coach-out');
  var list = document.getElementById('coach-list');
  var chips = Array.prototype.slice.call(document.querySelectorAll('.coach-chip'));
  var pager = document.getElementById('coach-pager');
  var prev = document.getElementById('coach-prev');
  var next = document.getElementById('coach-next');
  var nextLabel = next.querySelector('[data-label]');
  var pageLabel = document.getElementById('coach-page');
  var moreNote = document.getElementById('coach-more-note');
  var MAX_SHOWN = @json(\App\Services\PatternCoach::MAX_SHOWN);
  var busy = false;

  // The question being answered, one page per answer (3 patterns each), the page
  // on show, and whether the coach has run out of new patterns.
  var state = null;

  function setBusy(on, which) {
    busy = on;
    button.disabled = on;
    prev.disabled = on || !state || state.page === 0;
    next.disabled = on;
    label.textContent = on && which !== 'more' ? 'Thinking…' : 'Ask the coach';
    if (on && which === 'more') { nextLabel.textContent = 'Finding more…'; }
    else { updatePager(); }
    chips.forEach(function (chip) { chip.disabled = on; });
  }

  function note(text, bad) {
    moreNote.hidden = !text;
    moreNote.textContent = text || '';
    moreNote.classList.toggle('is-bad', !!bad);
  }

  function say(text, bad, source) {
    out.hidden = false;
    out.textContent = text;
    out.classList.toggle('is-bad', !!bad);

    if (source) {
      var note = document.createElement('span');
      note.className = 'coach-source';
      note.textContent = source;
      out.appendChild(note);
    }
  }

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) { node.className = cls; }
    if (text !== undefined) { node.textContent = text; }
    return node;
  }

  /** Swap a pattern into the simulator, keeping zoom, mode and colour. */
  function watch(pattern) {
    var main = document.getElementById('pattern');
    if (main && main.form) {
      main.value = pattern;
      main.form.submit();
      return;
    }
    window.location.href = COACH_URL.replace(/\/coach$/, '') + '?pattern=' + encodeURIComponent(pattern);
  }

  /** The routine, with the start and the throws in and out shown fainter than the pattern. */
  function spelled(item) {
    var box = el('span', 'p');
    if (!item.core) { box.textContent = item.pattern; return box; }

    function part(text, cls) {
      if (!text) { return; }
      if (box.childNodes.length) { box.appendChild(el('span', 'gap')); }
      box.appendChild(el('span', cls, text));
    }

    part(item.start + item.entry, 'edge');
    part(item.body, '');
    part(item.exit + item.end, 'edge');
    return box;
  }

  /** "Start on 4 · in 5 · 6262 · out 52 · finish on 4" */
  function steps(item) {
    var base = String(item.diabolos);
    var parts = ['Start on ' + base];
    if (item.entry) { parts.push('in ' + item.entry); }
    parts.push(item.repeats > 1 ? item.core + ' × ' + item.repeats : item.core);
    if (item.exit) { parts.push('out ' + item.exit); }
    parts.push('finish on ' + base);
    return parts.join(' · ');
  }

  function sourceLine(data) {
    var line = data.source === 'gemini'
      ? 'Suggested by Gemini (' + data.model + ')'
      : 'Built by DiaHub\'s own siteswap rules';
    if (data.patterns && data.patterns.length) { line += ' · every pattern checked'; }
    if (data.rejected > 0) {
      line += ' · ' + data.rejected + ' AI ' + (data.rejected === 1 ? 'suggestion' : 'suggestions')
        + ' failed the check and ' + (data.rejected === 1 ? 'was' : 'were') + ' hidden';
    }
    return line;
  }

  /** Every pattern shown so far for this question, so "More" can skip them. */
  function shownPatterns() {
    var all = [];
    if (!state) { return all; }
    state.pages.forEach(function (page) {
      (page.patterns || []).forEach(function (item) { all.push(item.core || item.pattern); });
    });
    return all;
  }

  function pageHasPatterns(page) {
    return !!(page && page.patterns && page.patterns.length);
  }

  /** On the last page, "Next" asks the coach for 3 more, until it runs out. */
  function canAskMore() {
    return !!state && !state.done && pageHasPatterns(state.pages[0])
      && shownPatterns().length < MAX_SHOWN;
  }

  function updatePager() {
    if (!state || !pageHasPatterns(state.pages[0])) { pager.hidden = true; return; }

    var last = state.pages.length - 1;
    var onLast = state.page === last;

    pager.hidden = false;
    pageLabel.textContent = 'Page ' + (state.page + 1) + ' of ' + state.pages.length;
    prev.hidden = state.page === 0;
    prev.disabled = busy || state.page === 0;
    next.hidden = onLast && !canAskMore();
    next.disabled = busy;
    nextLabel.textContent = onLast ? 'More ›' : 'Next ›';
  }

  /** Show one page: its answer, then its patterns. */
  function showPage(index) {
    state.page = Math.max(0, Math.min(index, state.pages.length - 1));
    var page = state.pages[state.page];

    say(page.reply, false, sourceLine(page));
    list.innerHTML = '';
    addItems(page.patterns);
    updatePager();
    remember();
  }

  function addItems(items) {
    (items || []).forEach(function (item) {
      var row = el('div', 'coach-item' + (item.pattern === CURRENT ? ' is-current' : ''));
      var top = el('div', 'top');
      top.appendChild(spelled(item));

      var go = el('button', 'btn btn-ghost btn-sm', item.pattern === CURRENT ? 'On screen' : 'Watch it');
      go.type = 'button';
      go.disabled = item.pattern === CURRENT;
      go.addEventListener('click', function () { watch(item.pattern); });
      top.appendChild(go);

      row.appendChild(top);
      row.appendChild(el('div', 'n', item.name));
      if (item.why) { row.appendChild(el('div', 'w', item.why)); }

      if (item.core) { row.appendChild(el('div', 'steps', steps(item))); }

      var meta = el('div', 'm', item.summary + ' · ' + (item.period ? item.period + ' beats from start to finish · ' : ''));
      meta.appendChild(el('span', 'ok', 'checked'));
      row.appendChild(meta);

      list.appendChild(row);
    });
  }

  function remember() {
    try { sessionStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (e) {}
  }

  /** Send a request to the coach, then hand the answer to done(). */
  function post(body, done, failed) {
    fetch(COACH_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(body)
    })
      .then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
          return { status: response.status, data: data };
        });
      })
      .then(function (result) {
        if (result.status === 200) { done(result.data); return; }

        var message = 'The coach could not answer. Please try again.';
        if (result.status === 419) { message = 'Your session has expired. Please refresh the page and try again.'; }
        else if (result.status === 429) { message = 'That is a lot of questions in a minute. Please wait a moment and try again.'; }
        else if (result.status === 401) { message = 'Please sign in again to use the coach.'; }
        else if (result.data && result.data.errors) {
          var first = Object.keys(result.data.errors)[0];
          if (first) { message = result.data.errors[first][0]; }
        }
        failed(message);
      })
      .catch(function () {
        failed('The coach could not be reached. Check the server is running and try again.');
      })
      .then(function () { setBusy(false); });
  }

  function ask(text) {
    text = String(text || '').trim();
    if (busy) { return; }
    if (text.length < 2) {
      say('Type what you would like first, for example "a long pattern for 4 diabolos".', true);
      return;
    }

    state = null;
    setBusy(true, 'ask');
    say('The coach is working on it. Each pattern is checked before it is shown…', false);
    list.innerHTML = '';
    pager.hidden = true;
    note('');

    post({ question: text, current: CURRENT }, function (data) {
      state = { asked: text, pages: [data], page: 0, done: false };
      showPage(0);
    }, function (message) {
      say(message, true);
    });
  }

  /** Ask the same question again for a new page, skipping every pattern already shown. */
  function askMore() {
    if (busy || !canAskMore()) { return; }

    setBusy(true, 'more');
    note('');

    post({ question: state.asked, current: CURRENT, exclude: shownPatterns() }, function (data) {
      if (!pageHasPatterns(data)) {
        state.done = true;
        note(data.reply || 'There are no more new patterns for this request.', false);
        updatePager();
        remember();
        return;
      }

      state.pages.push(data);
      showPage(state.pages.length - 1);

      if (!canAskMore() && shownPatterns().length >= MAX_SHOWN) {
        note('That is ' + MAX_SHOWN + ' patterns for this request. Ask a new question to see different ones.', false);
      }
    }, function (message) {
      note(message, true);
    });
  }

  prev.addEventListener('click', function () {
    if (!busy && state && state.page > 0) { note(''); showPage(state.page - 1); }
  });

  next.addEventListener('click', function () {
    if (busy || !state) { return; }
    if (state.page < state.pages.length - 1) { showPage(state.page + 1); return; }
    askMore();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    ask(question.value);
  });

  // Enter sends, Shift + Enter starts a new line.
  question.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      ask(question.value);
    }
  });

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      question.value = chip.getAttribute('data-ask');
      ask(question.value);
    });
  });

  // Bring back the pages after "Watch it" reloads the page.
  try {
    var saved = JSON.parse(sessionStorage.getItem(STORE_KEY) || 'null');
    if (saved && saved.pages && saved.pages.length) {
      state = { asked: saved.asked || '', pages: saved.pages, page: saved.page || 0, done: !!saved.done };
    } else if (saved && saved.data) {
      // Saved by the earlier version of this page.
      state = { asked: saved.asked || '', pages: [saved.data].concat(saved.more || []), page: 0, done: false };
    }
    if (state) {
      question.value = state.asked;
      showPage(state.page);
    }
  } catch (e) { state = null; }
})();
</script>
@endauth
@endpush
