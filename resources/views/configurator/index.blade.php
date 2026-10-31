@extends('layouts.app')

@section('title', ($saved?->name ?? '3D Diabolo Configurator').' — DiaHub')
@section('topbar-eyebrow', '3D CONFIGURATOR')
@section('topbar-title', '3D Diabolo Configurator')

@push('styles')
<style>
  .cfg{ display:grid; grid-template-columns:minmax(0,7fr) minmax(0,5fr); gap:20px; align-items:start; }
  @media(max-width:1000px){ .cfg{ grid-template-columns:1fr; } }

  .stage{
    position:relative; border:1px solid var(--line); border-radius:var(--radius-m);
    overflow:hidden; background:var(--black-soft); min-height:440px;
  }
  .stage canvas{ display:block; width:100%; height:clamp(380px, 56vh, 540px); touch-action:none; }
  .stage .corner{ position:absolute; pointer-events:none; }
  .stage .hint{ top:16px; left:16px; }
  .stage .who{ bottom:16px; right:16px; font-family:var(--font-mono); font-size:11px; color:var(--white-faint); }

  .stage .notice{
    position:absolute; inset:0; display:none; align-items:center; justify-content:center;
    padding:32px; text-align:center; font-size:13px; line-height:1.7; color:var(--white-dim);
    background:var(--black-soft);
  }
  .stage.is-broken .notice{ display:flex; }
  .stage.is-broken canvas{ visibility:hidden; }

  .brand-grid{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:10px; }
  .brand-pick{
    text-align:left; padding:11px 13px; border:1px solid var(--line);
    border-radius:var(--radius-s); background:transparent; color:var(--white-dim);
    cursor:pointer; font-size:12.5px; line-height:1.35; transition:all .15s ease;
  }
  .brand-pick .where{ display:block; font-family:var(--font-mono); font-size:9.5px; opacity:.6; margin-top:3px; }
  .brand-pick:hover{ border-color:var(--line-strong); color:var(--white); }
  .brand-pick.is-on{ background:var(--white); color:var(--black); border-color:var(--white); font-weight:600; }
  .brand-pick.is-on .where{ opacity:.65; }

  .model-grid{ display:flex; gap:7px; flex-wrap:wrap; }
  .model-pick{
    padding:7px 12px; border:1px solid var(--line); border-radius:999px;
    background:transparent; color:var(--white-dim); cursor:pointer; font-size:12px;
    transition:all .15s ease;
  }
  .model-pick:hover{ border-color:var(--line-strong); color:var(--white); }
  .model-pick.is-on{ background:var(--white); color:var(--black); border-color:var(--white); font-weight:600; }

  .part{ padding:14px 0; border-top:1px solid var(--line); }
  .part[hidden]{ display:none; }
  .part:first-of-type{ border-top:none; padding-top:0; }
  .part-head{ display:flex; justify-content:space-between; align-items:baseline; gap:12px; }
  .part-head .what{ font-size:13px; }
  .part-head .now{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); }

  .swatches{ display:flex; gap:7px; flex-wrap:wrap; align-items:center; margin-top:11px; }
  .chip{
    width:36px; height:36px; border-radius:9px; cursor:pointer; padding:3px;
    background:var(--black-soft); border:1px solid var(--line);
    display:flex; align-items:center; justify-content:center;
    transition:transform .12s ease, border-color .12s ease, box-shadow .12s ease;
  }
  .chip svg{ width:100%; height:100%; display:block; }
  .chip:hover{ transform:translateY(-1px); border-color:var(--line-strong); }
  .chip.is-on{ border-color:var(--white); box-shadow:0 0 0 2px var(--black-soft), 0 0 0 3px var(--white); }

  .picker{ position:relative; width:36px; height:36px; }

  .buy-panel{ margin-top:20px; padding-top:18px; border-top:1px solid var(--line); }
  .buy-row{
    display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap;
    padding:12px 14px; margin-top:10px; border:1px solid var(--line); border-radius:var(--radius-m);
  }
  .buy-info{ flex:1; min-width:220px; }
  .buy-brand{ font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:8px; }
  .buy-origin{
    font-family:var(--font-mono); font-size:10px; font-weight:400; letter-spacing:.06em;
    text-transform:uppercase; color:var(--white-faint);
  }
  .buy-parts{ font-size:12px; color:var(--white-dim); line-height:1.6; margin-top:3px; }
  .buy-warn{ font-size:11.5px; color:#E8A33D; margin-top:4px; }
  .buy-note{ font-size:11px; color:var(--white-faint); line-height:1.6; margin-top:12px; }

  .swap-note{
    margin:10px 0 0; padding:9px 12px; font-size:12px; line-height:1.6;
    border-left:2px solid #E8A33D; background:rgba(232,163,61,.07); color:var(--white-dim);
  }
  .swap-note[hidden]{ display:none; }

  .import-toggle{
    height:36px; padding:0 12px; border-radius:9px; cursor:pointer;
    border:1px dashed var(--line-strong); background:transparent;
    color:var(--white-dim); font-size:11.5px;
  }
  .import-toggle:hover{ color:var(--white); border-color:var(--white-faint); }
  .imported{
    flex-basis:100%; display:flex; gap:7px; flex-wrap:wrap; align-items:center;
    padding:10px; border:1px solid var(--line); border-radius:var(--radius-s);
  }
  .imported-label{
    flex-basis:100%; font-family:var(--font-mono); font-size:10px;
    color:var(--white-faint); text-transform:uppercase; letter-spacing:.06em;
  }
  .picker input{
    position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; border:none; padding:0;
  }
  .picker .face{
    position:absolute; inset:0; border-radius:9px; pointer-events:none;
    border:1px dashed var(--white-faint); display:flex; align-items:center; justify-content:center;
    color:var(--white-faint); font-size:14px; line-height:1;
  }

  .ai-card{ border-color:var(--line-strong); }
  .ai-out{
    margin-top:14px; padding:12px 14px; border-left:2px solid var(--success);
    font-size:12px; line-height:1.65; color:var(--white-dim);
  }
  .ai-out.is-bad{ border-left-color:var(--danger); color:var(--danger); }
  .ai-out[hidden]{ display:none; }

  .saved-row{
    display:flex; align-items:center; gap:12px; padding:10px 12px;
    border:1px solid var(--line); border-radius:var(--radius-s);
  }
  .saved-row + .saved-row{ margin-top:8px; }
  .saved-row .dots{ display:flex; gap:4px; flex:none; }
  .saved-row .dots span{ width:13px; height:13px; border-radius:50%; border:1px solid var(--line-strong); }
  .saved-row form{ margin:0; }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Module 06</div>
    <h1 class="display-2 mt-12">3D Diabolo Configurator</h1>
    <p class="text-dim mt-8" style="max-width:560px;">
      Customise components across four brands, then let AI recommend a
      colourway matched to your style.
    </p>
  </div>

  @if ($aiReady)
    <span class="badge badge-live badge-dot">AI Colour Customiser active</span>
  @else
    <span class="badge">AI Colour Customiser needs a Gemini key</span>
  @endif
</div>

@if ($saved)
  <div class="card mb-24 flex items-center gap-14" style="flex-wrap:wrap;">
    <span class="badge">Saved design</span>
    <span style="font-size:13.5px; flex:1; min-width:200px;">{{ $saved->name }}</span>
    <span class="text-faint mono" style="font-size:11px;">
      by {{ $saved->owner?->name ?? 'a member' }} &middot; {{ $saved->created_at?->format('j M Y') }}
    </span>
    <a href="{{ route('configurator.index') }}" class="btn btn-ghost btn-sm">Start a fresh one</a>
  </div>
@endif

<div class="cfg">

  {{-- The 3D model (FR20, FR22) --}}
  <div class="card" style="display:flex; flex-direction:column;">
    <div class="stage" id="stage">
      <canvas id="scene"></canvas>
      <span class="badge corner hint">Drag to rotate &middot; scroll to zoom</span>
      <span class="corner who" id="caption"></span>
      <div class="notice" id="stage-notice"></div>
    </div>

    <div class="flex gap-10 mt-20 justify-between" style="flex-wrap:wrap;">
      <div class="flex gap-10">
        <button type="button" class="btn btn-ghost btn-sm" id="reset-view">&#8634; Reset view</button>
        <button type="button" class="btn btn-ghost btn-sm" id="spin-toggle" aria-pressed="false">Spin</button>
      </div>

      @auth
        <form method="POST" action="{{ route('configurator.store') }}" class="flex gap-10" id="save-form" style="flex-wrap:wrap;">
          @csrf
          <input type="text" name="name" maxlength="80" required
                 placeholder="Name this design"
                 value="{{ old('name') }}"
                 style="padding:9px 13px; font-size:12.5px; border-radius:var(--radius-s);
                        border:1px solid var(--line); background:var(--black-soft); color:var(--white);">

          {{-- Updated as the design changes, so the saved design matches the screen. --}}
          <input type="hidden" name="brand" id="f-brand" value="{{ $design['brand'] }}">
          <input type="hidden" name="model" id="f-model" value="{{ $design['model'] }}">
          <input type="hidden" name="cup_hex" id="f-cup" value="{{ $design['cup_hex'] }}">
          <input type="hidden" name="axle_hex" id="f-axle" value="{{ $design['axle_hex'] }}">
          <input type="hidden" name="hub_hex" id="f-hub" value="{{ $design['hub_hex'] }}">
          <input type="hidden" name="ring_hex" id="f-ring" value="{{ $design['ring_hex'] }}">
          <input type="hidden" name="washer_hex" id="f-washer" value="{{ $design['washer_hex'] }}">
          <input type="hidden" name="string_hex" id="f-string" value="{{ $design['string_hex'] }}">
          <input type="hidden" name="stick_hex" id="f-stick" value="{{ $design['stick_hex'] }}">
          <input type="hidden" name="ai_wanted" id="f-ai-wanted" value="">
          <input type="hidden" name="ai_purpose" id="f-ai-purpose" value="">
          <input type="hidden" name="ai_reason" id="f-ai-reason" value="">

          <button type="submit" class="btn btn-primary btn-sm">Save configuration</button>
        </form>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in to save</a>
      @endauth
    </div>

    {{-- Where to buy: one shop link per brand used in the design. --}}
    <div class="buy-panel" id="buy-panel" aria-live="polite">
      <div class="eyebrow">Where to buy this design</div>
      <div id="buy-list"></div>
      <p class="buy-note">
        Links open each brand's own shop in a new tab. DiaHub does not sell
        diabolos and is not linked to these shops, so check the price and
        stock there.
      </p>
    </div>
  </div>

  {{-- The controls --}}
  <div class="flex-col gap-20">

    <div class="card">
      <div class="eyebrow mb-16">Brand</div>
      <div class="brand-grid" id="brands">
        @foreach ($brands as $brand)
          <button type="button" class="brand-pick {{ $brand['key'] === $design['brand'] ? 'is-on' : '' }}"
                  data-brand="{{ $brand['key'] }}">
            {{ $brand['name'] }}
            <span class="where">{{ $brand['origin'] }}</span>
          </button>
        @endforeach
      </div>
      <p class="text-dim mt-16" style="font-size:12px; line-height:1.6;" id="brand-blurb"></p>
    </div>

    <div class="card">
      <div class="eyebrow mb-16">Model</div>
      <div class="model-grid" id="models"></div>
      <p class="text-faint mt-14" style="font-size:11px; line-height:1.6;">
        Which parts a diabolo has depends on the model, so the choices
        below change with it.
      </p>
    </div>

    <div class="card">
      <div class="eyebrow mb-16">Components</div>

      <div class="part" id="row-cup">
        <div class="part-head">
          <span class="what">Cup colour</span>
          <span class="now" id="name-cup"></span>
        </div>
        <div class="swatches" id="cup-swatches"></div>
        <p class="swap-note" id="swap-note" role="status" hidden></p>
      </div>

      <div class="part" id="row-ring">
        <div class="part-head">
          <span class="what">Stability ring</span>
          <span class="now" id="name-ring"></span>
        </div>
        <div class="swatches" id="ring-swatches"></div>
      </div>

      <div class="part" id="row-hub">
        <div class="part-head">
          <span class="what">Hubs</span>
          <span class="now" id="name-hub"></span>
        </div>
        <div class="swatches" id="hub-swatches"></div>
      </div>

      <div class="part" id="row-washer">
        <div class="part-head">
          <span class="what">Washers</span>
          <span class="now" id="name-washer"></span>
        </div>
        <div class="swatches" id="washer-swatches"></div>
      </div>

      <div class="part" id="row-axle">
        <div class="part-head">
          <span class="what">Axle</span>
          <span class="now" id="name-axle"></span>
        </div>
        <div class="swatches" id="axle-swatches"></div>
      </div>

      <div class="part" id="row-string">
        <div class="part-head">
          <span class="what">String</span>
          <span class="now" id="name-string"></span>
        </div>
        <div class="swatches" id="string-swatches"></div>
      </div>

      <div class="part" id="row-stick">
        <div class="part-head">
          <span class="what">Handsticks</span>
          <span class="now" id="name-stick"></span>
        </div>
        <div class="swatches" id="stick-swatches"></div>
      </div>
    </div>

    {{-- AI Colour Customiser (FR17 to FR19) --}}
    <div class="card ai-card">
      <div class="flex items-center gap-10 mb-16">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4z"/></svg>
        <div class="eyebrow" style="margin:0;">AI colour recommendation</div>
      </div>

      <div class="field">
        <label for="ai-wanted">Preferred colours <span class="text-faint">(optional)</span></label>
        <input type="text" id="ai-wanted" maxlength="200"
               placeholder="e.g. monochrome with silver accents">
      </div>

      <div class="field">
        <label for="ai-purpose">Intended use</label>
        <select id="ai-purpose">
          @foreach ($purposes as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>

      @auth
        @if ($aiReady)
          <button type="button" class="btn btn-primary btn-block mt-8" id="ai-go">
            <span data-label>Generate with Gemini</span>
          </button>
        @else
          <button type="button" class="btn btn-primary btn-block mt-8 is-inert" disabled>
            Generate with Gemini
          </button>
          <p class="text-faint mt-14" style="font-size:11.5px; line-height:1.6;">
            No Gemini key is configured, so a recommendation cannot be
            requested. Set GEMINI_API_KEY in .env and the button becomes live.
          </p>
        @endif
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-block mt-8">Sign in for a recommendation</a>
      @endauth

      <p class="ai-out" id="ai-out" hidden></p>

      <p class="text-faint mt-14" style="font-size:11px; line-height:1.6;">
        The recommendation is applied to the model straight away. Every
        colour can still be changed by hand afterwards.
      </p>
    </div>

    @auth
      @if ($mine->isNotEmpty())
        <div class="card">
          <div class="flex justify-between items-center mb-16">
            <div class="eyebrow">My designs</div>
            <span class="badge">{{ $mine->count() }}</span>
          </div>

          @foreach ($mine as $one)
            <div class="saved-row">
              <div class="dots">
                @foreach ($one->swatches() as $swatch)
                  <span style="background:{{ $swatch['hex'] }};" title="{{ $swatch['label'] }}"></span>
                @endforeach
              </div>

              <a href="{{ route('configurator.show', $one) }}" style="flex:1; min-width:0; font-size:12.5px;">
                {{ $one->name }}
                <span class="text-faint mono" style="display:block; font-size:10px; margin-top:2px;">
                  {{ $one->brand_name }}@if ($one->cameFromAi()) &middot; from Gemini @endif
                </span>
              </a>

              <form method="POST" action="{{ route('configurator.destroy', $one) }}"
                    onsubmit="return confirm('Delete this design?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-text btn-sm">Delete</button>
              </form>
            </div>
          @endforeach
        </div>
      @endif
    @endauth

  </div>
</div>

@if ($saved?->cameFromAi())
  <div class="card mt-24">
    <div class="eyebrow mb-16">How this one was chosen</div>
    @if ($saved->ai_wanted)
      <p class="text-dim" style="font-size:13px;">Asked for: {{ $saved->ai_wanted }}</p>
    @endif
    @if ($saved->ai_reason)
      <p class="text-dim mt-8" style="font-size:13px; line-height:1.7;">{{ $saved->ai_reason }}</p>
    @endif
  </div>
@endif

@endsection

@push('scripts')
{{-- The import map, emitted whole from PHP. --}}
<script type="importmap">
{!! json_encode(['imports' => $threeImports], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

<script type="module">
// The 3D Diabolo Configurator (FR20 to FR22).
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

// Runs once both imports have loaded, so the fallback can tell a load failure from a code
// error.
window.__diahubModuleStarted = true;

const BRANDS = @json($brands);
const AXLE_RADIUS = @json($axleRadius);
const AXLE_GAPS = @json($axleGaps);

/** Which kind of axle a colour belongs to. */
function axleTypeOf(hex) {
  const found = allAxles().find(function (a) {
    return a.hex.toUpperCase() === String(hex).toUpperCase();
  });

  return found ? found.type : 'fixed';
}

/** Every axle offered: the shared list and any brand's own. */
function allAxles() {
  return BRANDS.reduce(function (all, brand) {
    return all.concat(brand.axles || []);
  }, AXLES);
}

/** How many rings the lathe uses along the wall of one cup. */
const PROFILE_STEPS = 48;

/** How many along the rolled bead at the rim. Few, but it is small. */
const LIP_STEPS = 10;

/** How far up the cup the hub collar reaches, as a fraction of its length. */
const HUB_RISE = 0.12;

/** How many segments around the axis. Below about 40 the rim goes faceted. */
const ROUND_STEPS = 72;

const state = @json($design);

const stage = document.getElementById('stage');
const canvas = document.getElementById('scene');
const notice = document.getElementById('stage-notice');

function giveUp(message) {
  stage.classList.add('is-broken');
  notice.textContent = message;
}

// The scene

let renderer;

try {
  renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: false });
} catch (error) {
  giveUp('This browser could not start WebGL, which the 3D model needs. '
    + 'Everything else on this page still works, and the colours you choose are still saved.');
}

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 100);

let controls = null;

if (renderer) {
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;

  // Lit by an environment rather than by lamps.
  renderer.toneMapping = THREE.ACESFilmicToneMapping;

  // Exposure held below one on purpose.
  renderer.toneMappingExposure = 0.82;

  // The room is there to light the solid, not to be seen in it.
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.45;
  pmrem.dispose();

  controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.dampingFactor = 0.07;
  // No panning: FR20 asks for rotate and zoom only.
  controls.enablePan = false;
  // Stop short of the poles so the view never flips.
  controls.minPolarAngle = 0.18;
  controls.maxPolarAngle = Math.PI - 0.18;
}

// Sky above, floor below, and no lamp anywhere.
const sky = new THREE.HemisphereLight(0xFFFFFF, 0x5A5E63, 0.78);
scene.add(sky);

// Building the diabolo

// Two groups, framed together but moved separately.
const subject = new THREE.Group();
scene.add(subject);

const diabolo = new THREE.Group();
subject.add(diabolo);

const kit = new THREE.Group();
subject.add(kit);

// Moulded plastic, and matte with it.
function moulded(extra) {
  return new THREE.MeshPhysicalMaterial(Object.assign({
    roughness: 0.62,
    metalness: 0.0,
    clearcoat: 0.0,
    clearcoatRoughness: 0.0,
    side: THREE.DoubleSide,
  }, extra || {}));
}

const cupMaterial = moulded({ roughness: 0.58 });

// Solid part of a half-transparent cup (Sundia Magforce).
const cupBaseMaterial = moulded({ roughness: 0.58 });

// The line where a V base meets the bowl: the cup colour, a shade deeper.
const cupLineMaterial = moulded({ roughness: 0.5 });
const hubMaterial = moulded();
const ringMaterial = moulded({ roughness: 0.60 });
const washerMaterial = moulded();
const axleMaterial = moulded();

// Never recoloured: a nut is a nut.
const nutMaterial = new THREE.MeshPhysicalMaterial({
  color: 0x9FA3A6, roughness: 0.46, metalness: 0.85, side: THREE.DoubleSide,
});

// The waist of the axle, which is bare metal on every axle sold.
const axleWaistMaterial = new THREE.MeshPhysicalMaterial({
  color: 0xC3C7CA, roughness: 0.34, metalness: 0.95, side: THREE.DoubleSide,
});
const stringMaterial = new THREE.MeshStandardMaterial({ roughness: 0.92, metalness: 0.0 });

/** How a part is made, which decides how it catches the light. */
const FINISHES = {
  plastic: { roughness: 0.62, metalness: 0.0, clearcoat: 0.0, clearcoatRoughness: 0.0 },
  // Brushed rather than polished.
  metal: { roughness: 0.44, metalness: 0.88, clearcoat: 0.0, clearcoatRoughness: 0.0 },
  carbon: { roughness: 0.76, metalness: 0.22, clearcoat: 0.0, clearcoatRoughness: 0.0 },
  // The carbon disc has its own materials; this is only a fallback.
  weave: { roughness: 0.42, metalness: 0.12, clearcoat: 0.55, clearcoatRoughness: 0.28 },
  // Half-transparent moulded plastic with no shine (the Sundia Magforce).
  translucent: { roughness: 0.35, metalness: 0.0, clearcoat: 0.0, clearcoatRoughness: 0.0,
                 opacity: 0.78 },
};

function dress(material, hex, finish) {
  const recipe = FINISHES[finish] || FINISHES.plastic;

  material.color.set(hex);
  material.roughness = recipe.roughness;
  material.metalness = recipe.metalness;
  material.clearcoat = recipe.clearcoat;
  material.clearcoatRoughness = recipe.clearcoatRoughness;

  // See-through or solid.
  const opacity = recipe.opacity === undefined ? 1 : recipe.opacity;

  material.transparent = opacity < 1;
  material.opacity = opacity;
  material.depthWrite = opacity >= 1;

  material.needsUpdate = true;
}

/** The finish recorded against a colour in a palette, if any. */
function finishOf(field, hex) {
  const swatch = (swatchesFor(field) || []).find(function (s) {
    return s.hex.toUpperCase() === String(hex).toUpperCase();
  });

  // A freely picked colour is plastic.
  return swatch ? (swatch.finish || 'plastic') : 'plastic';
}

// The painted shaft of a handstick, which is a colour on the panel.
const stickMaterial = moulded({ roughness: 0.58 });

// Grip and ferrule are never recoloured.
const stickTrimMaterial = new THREE.MeshPhysicalMaterial({
  color: 0xE8E7E2, roughness: 0.55, metalness: 0.0, side: THREE.DoubleSide,
});

// The parts of a cup

/** Where the hub ends and whatever comes next begins. */
function hubEdge(shape) {
  return { radius: shape.rim * shape.hub, along: shape.length * shape.hubRise };
}

/** Where the stability ring ends, or the hub edge on a model without one. */
function ringEdge(shape) {
  if (shape.ring === null) { return hubEdge(shape); }

  return {
    radius: shape.rim * shape.ring,
    along: shape.length * (shape.hubRise + shape.ringRise),
  };
}

/** The hub: a shallow cone from the axle out to its own edge. */
function hubProfile(shape) {
  const edge = hubEdge(shape);
  const points = [];

  // Flared hub when the brand sets `hubCurve` (MyDiabolo).
  if (shape.hubCurve) {
    const foot = AXLE_RADIUS * 1.4;
    const STEPS = 20;

    points.push(new THREE.Vector2(0, 0));

    for (let i = 0; i <= STEPS; i++) {
      const t = i / STEPS;
      points.push(new THREE.Vector2(
        foot + (edge.radius - foot) * Math.pow(t, shape.hubCurve),
        edge.along * t
      ));
    }

    return points;
  }

  for (let i = 0; i <= 10; i++) {
    const t = i / 10;
    points.push(new THREE.Vector2(
      AXLE_RADIUS + (edge.radius - AXLE_RADIUS) * Math.pow(t, 0.75),
      edge.along * t
    ));
  }

  return points;
}

/** The stability ring: a rounded band between hub and cup edge. */
function ringProfile(shape) {
  const from = hubEdge(shape);
  const to = ringEdge(shape);
  const points = [];

  for (let i = 0; i <= 14; i++) {
    const t = i / 14;
    points.push(new THREE.Vector2(
      from.radius + (to.radius - from.radius) * Math.sin(t * Math.PI / 2),
      from.along + (to.along - from.along) * t
    ));
  }

  return points;
}

/** The cup: a shell, not a surface. */
function cupProfile(shape) {
  const base = ringEdge(shape);
  const lipR = shape.rim * shape.lip;
  const wallTop = shape.length - lipR;
  const points = [];

  // 1. Up the outside, easing out to meet the rim.
  for (let i = 0; i <= PROFILE_STEPS; i++) {
    const t = i / PROFILE_STEPS;
    const eased = Math.pow(Math.sin(t * Math.PI / 2), shape.flare);

    points.push(new THREE.Vector2(
      base.radius + (shape.rim - base.radius) * eased,
      base.along + (wallTop - base.along) * t
    ));
  }

  // 2. Over the rim.
  for (let i = 1; i <= LIP_STEPS; i++) {
    const angle = (i / LIP_STEPS) * Math.PI;

    points.push(new THREE.Vector2(
      shape.rim - lipR + lipR * Math.cos(angle),
      wallTop + lipR * Math.sin(angle)
    ));
  }

  // 3. Back down the inside, which is not one smooth dish.
  const innerTop = shape.rim - 2 * lipR;
  const floorY = hubEdge(shape).along;
  // The floor is a broad disc, not a point.
  const floorR = shape.rim * 0.30;
  const depth = wallTop - floorY;

  /** The inner wall's radius a fraction t of the way up from the floor. */
  function inner(t, top) {
    return floorR + (top - floorR) * Math.pow(Math.sin(t * Math.PI / 2), shape.flare);
  }

  // 3a. Down from the rim as far as the ledge.
  const upperSteps = Math.max(2, Math.round(PROFILE_STEPS * (1 - shape.step)));

  for (let i = 1; i <= upperSteps; i++) {
    const t = 1 - (1 - shape.step) * (i / upperSteps);

    points.push(new THREE.Vector2(inner(t, innerTop), floorY + depth * t));
  }

  // 3b. The ledge: a flat shelf where the moulding steps in.
  const shelfOuter = inner(shape.step, innerTop);
  const shelfInner = shelfOuter - shape.rim * shape.stepIn;

  points.push(new THREE.Vector2(shelfInner, floorY + depth * shape.step));

  // 3c. And the shallower dish below it, down to the floor.
  const lowerSteps = Math.max(2, Math.round(PROFILE_STEPS * shape.step));

  for (let i = 1; i <= lowerSteps; i++) {
    const u = 1 - i / lowerSteps;

    points.push(new THREE.Vector2(inner(u, shelfInner), floorY + depth * shape.step * u));
  }

  // 4. In across the floor, which is the disc the washer sits on.
  points.push(new THREE.Vector2(AXLE_RADIUS, floorY));

  return points;
}

/** The height of the cup's inside floor, which the washer rests on. */
function floorOf(shape) {
  return isBowl(shape) ? bowlOf(shape).platformY : hubEdge(shape).along;
}

/** The washer: a flat disc sitting inside the cup against the hub. */
/** How big the washer is and where it sits. */
function washerSize(shape, woven) {
  const outer = isBowl(shape)
    ? bowlOf(shape).floorR * 0.58
    : Math.min(shape.rim * 0.22, hubEdge(shape).radius * 0.72);

  return {
    outer: outer,
    seat: floorOf(shape),
    // The woven disc is flat, so the nut stands straight on its face.
    bossHeight: outer * (woven ? WOVEN_THICKNESS : 0.26),
  };
}

function washerProfile(shape) {
  const size = washerSize(shape);
  const outer = size.outer;
  const seat = size.seat;

  const rimThickness = outer * 0.10;
  const bossRadius = outer * 0.30;
  const bossHeight = size.bossHeight;

  // Solid to the middle, and dished.
  return [
    new THREE.Vector2(0, seat),
    new THREE.Vector2(outer, seat),
    new THREE.Vector2(outer, seat + rimThickness),
    new THREE.Vector2(bossRadius * 1.35, seat + rimThickness * 1.4),
    new THREE.Vector2(bossRadius, seat + bossHeight * 0.88),
    new THREE.Vector2(bossRadius, seat + bossHeight),
    new THREE.Vector2(0, seat + bossHeight),
  ];
}

/** The cap nut that holds the washer on. */
function nutProfile(shape, woven) {
  const size = washerSize(shape, woven);
  const radius = size.outer * 0.19;

  // Sits on the washer's collar.
  const base = size.seat + size.bossHeight;
  const barrel = size.outer * 0.15;
  const dome = size.outer * 0.20;

  const points = [
    new THREE.Vector2(0, base),
    new THREE.Vector2(radius, base),
    new THREE.Vector2(radius, base + barrel),
  ];

  // A quarter turn closes the dome over the top.
  const STEPS = 10;
  for (let i = 1; i <= STEPS; i++) {
    const angle = (i / STEPS) * Math.PI / 2;

    points.push(new THREE.Vector2(
      radius * Math.cos(angle),
      base + barrel + dome * Math.sin(angle)
    ));
  }

  return points;
}

// The rounded diabolo (Diabolo Design)

/** The glossy finish of the rounded diabolo's cups. */
const BOWL_GLOSS = { roughness: 0.32, clearcoat: 0.7, clearcoatRoughness: 0.1 };

/** Whether a shape is the rounded diabolo rather than a lathed cone. */
function isBowl(shape) {
  return shape.style === 'bowl';
}

/** Where the neck ends and the bowl begins. */
function bowlNeckEdge(shape) {
  return { radius: shape.rim * shape.neck, along: shape.length * shape.neckRise };
}

/** A point on the bowl's curve. */
function bowlPoint(radius, depth, top, fullness, theta) {
  const power = 2 / fullness;

  return new THREE.Vector2(
    radius * Math.pow(Math.sin(theta), power),
    top - depth * Math.pow(Math.cos(theta), power)
  );
}

/** The angle at which the bowl's curve reaches a given radius. */
function bowlAngleAt(radius, of, fullness) {
  return Math.asin(Math.pow(Math.min(1, radius / of), fullness / 2));
}

/** The bowl, as one part or as two. */
function addBowlCup(shape, gap) {
  const points = bowlCupProfile(shape);

  if (shape.pattern === 'falcon') {
    addPatternCup(points, shape, gap);
    return;
  }

  if (!shape.solidBase) {
    addPart(points, cupMaterial, gap);
    return;
  }

  const cut = shape.rim * shape.solidBase;
  let out = points.outerLine;
  let back = points.innerLine;

  // Without a V base, cut where the outline crosses the radius.
  if (out === undefined) {
    out = points.findIndex(function (p) { return p.x >= cut; });
    back = -1;
    points.forEach(function (p, i) { if (p.x >= cut) { back = i; } });
  }

  if (out < 1 || back <= out) {
    addPart(points, cupMaterial, gap);
    return;
  }

  addPart(points.slice(0, out + 1), cupBaseMaterial, gap);
  addWall(points, out, back, shape, gap);
  addPart(points.slice(back), cupBaseMaterial, gap);

  // The ring where the V base meets the bowl, a shade darker.
  if (points.outerLine !== undefined) {
    [points[out], points[back]].forEach(function (at) {
      const ring = new THREE.TorusGeometry(at.x, CUP_LINE_WIDTH, 8, ROUND_STEPS);
      ring.rotateX(Math.PI / 2);
      ring.translate(0, at.y, 0);
      addPart(ring, cupLineMaterial, gap);
    });
  }
}

/** The wall between the solid base and the rim. */
function addWall(points, out, back, shape, gap) {
  if (!shape.solidRim || points.rimFrom === undefined) {
    addPart(points.slice(out, back + 1), cupMaterial, gap);
    return;
  }

  // The rim band starts this far down from the top of the wall.
  const bandY = points[points.rimFrom].y - shape.length * shape.solidRim;
  let up = points.rimFrom;
  let down = points.rimTo;

  while (up > out + 1 && points[up - 1].y >= bandY) { up--; }
  while (down < back - 1 && points[down + 1].y >= bandY) { down++; }

  addPart(points.slice(out, up + 1), cupMaterial, gap);
  addPart(points.slice(up, down + 1), cupBaseMaterial, gap);
  addPart(points.slice(down, back + 1), cupMaterial, gap);
}

// The Falcon's cup

const PATTERN_W = 512;
const PATTERN_H = 256;
const patternCanvas = document.createElement('canvas');
patternCanvas.width = PATTERN_W;
patternCanvas.height = PATTERN_H;

const patternAlphaCanvas = document.createElement('canvas');
patternAlphaCanvas.width = PATTERN_W;
patternAlphaCanvas.height = PATTERN_H;

const patternMap = new THREE.CanvasTexture(patternCanvas);
patternMap.colorSpace = THREE.SRGBColorSpace;
patternMap.wrapS = THREE.RepeatWrapping;

const patternAlpha = new THREE.CanvasTexture(patternAlphaCanvas);
patternAlpha.wrapS = THREE.RepeatWrapping;

const patternMaterial = new THREE.MeshPhysicalMaterial({
  color: 0xFFFFFF, map: patternMap, alphaMap: patternAlpha,
  transparent: true, depthWrite: false, side: THREE.DoubleSide,
  roughness: 0.5, metalness: 0.0,
});

/** The coloured blocks on a Falcon cup. */
const BLOCK_HALF = 0.32;
const BLOCK_SCALE = 0.8;
const BLOCK_CORNER = 0.035;
const BLOCK_SOFT = 0.012;

/** The frost the clear parts are, and how see-through each part is. */
const FROST = [244, 245, 246];
const CLEAR_OPACITY = 0.5;
const COLOUR_OPACITY = 0.82;

/** Paint the pattern in a colour. */
function paintPattern(hex, shape) {
  const value = parseInt(String(hex).replace('#', ''), 16);
  const colour = [(value >> 16) & 255, (value >> 8) & 255, value & 255];
  const lobes = shape.lobes || 6;
  const low = shape.colourTo || 0.36;
  const high = shape.lobesTo || 0.68;

  const ctx = patternCanvas.getContext('2d');
  const actx = patternAlphaCanvas.getContext('2d');
  const image = ctx.createImageData(PATTERN_W, PATTERN_H);
  const alpha = actx.createImageData(PATTERN_W, PATTERN_H);

  function smooth(edge0, edge1, x) {
    const t = Math.min(1, Math.max(0, (x - edge0) / (edge1 - edge0)));
    return t * t * (3 - 2 * t);
  }

  for (let row = 0; row < PATTERN_H; row++) {
    // Canvas rows run top down; the texture puts the top row at the rim.
    const h = 1 - row / (PATTERN_H - 1);

    for (let col = 0; col < PATTERN_W; col++) {
      // Distance from the nearest block's centre, 0 to 0.5.
      const phase = (lobes * col / PATTERN_W) % 1;
      const across = Math.min(phase, 1 - phase);
      let k;

      if (h <= low) {
        k = 1;
      } else {
        // A block: straight sides, flat top, rounded top corners.
        const qx = across * BLOCK_SCALE - (BLOCK_HALF * BLOCK_SCALE - BLOCK_CORNER);
        const qy = h - (high - BLOCK_CORNER);
        const outside = Math.hypot(Math.max(qx, 0), Math.max(qy, 0))
          + Math.min(Math.max(qx, qy), 0) - BLOCK_CORNER;

        k = 1 - smooth(-BLOCK_SOFT, BLOCK_SOFT, outside);
      }

      const i = (row * PATTERN_W + col) * 4;

      for (let c = 0; c < 3; c++) { image.data[i + c] = Math.round(FROST[c] + (colour[c] - FROST[c]) * k); }
      image.data[i + 3] = 255;

      const a = Math.round(255 * (CLEAR_OPACITY + (COLOUR_OPACITY - CLEAR_OPACITY) * k));
      alpha.data[i] = alpha.data[i + 1] = alpha.data[i + 2] = a;
      alpha.data[i + 3] = 255;
    }
  }

  ctx.putImageData(image, 0, 0);
  actx.putImageData(alpha, 0, 0);
  patternMap.needsUpdate = true;
  patternAlpha.needsUpdate = true;
}

/** Patterned cup: texture mapped by height so inside and outside line up. */
function addPatternCup(points, shape, gap) {
  const geometry = new THREE.LatheGeometry(points, ROUND_STEPS);
  const position = geometry.getAttribute('position');
  const uv = geometry.getAttribute('uv');

  for (let i = 0; i < uv.count; i++) {
    uv.setY(i, Math.min(1, Math.max(0, position.getY(i) / shape.length)));
  }

  uv.needsUpdate = true;
  addPart(geometry, patternMaterial, gap);
}

/** How thick the line round a V base is drawn. */
const CUP_LINE_WIDTH = 0.0035;

/** The height of the bowl's outside surface at a given radius. */
function bowlOuterAt(shape, radius) {
  return bowlOf(shape).outerAt(radius);
}

/** The hub: a flared cone with a wide, flat base that steps out from the bowl. */
function bowlHubProfile(shape) {
  const base = shape.rim * shape.hub;
  const edge = shape.rim * shape.hubLip;
  const seat = bowlOuterAt(shape, base);
  const top = seat - edge;
  const foot = AXLE_RADIUS * 1.35;
  const points = [new THREE.Vector2(0, 0)];
  const STEPS = 24;

  // 1. The cone, from the axle out to the top of the base.
  for (let i = 0; i <= STEPS; i++) {
    const t = i / STEPS;

    points.push(new THREE.Vector2(foot + (base - foot) * Math.pow(t, shape.hubFlare || 1.4), top * t));
  }

  // 2. The base's edge, with its top corner softened, down into the bowl.
  points.push(new THREE.Vector2(base, top + edge * 0.25));
  points.push(new THREE.Vector2(base, seat + 0.004));

  return points;
}

/** The measurements both sides of the bowl's wall are drawn from. */
function bowlOf(shape) {
  const edge = bowlNeckEdge(shape);
  const lipR = shape.rim * shape.lip;
  const wallTop = shape.length - lipR;
  const n = shape.fullness;
  const wall = 2 * lipR;

  // V-shaped base (Sundia Magforce): a straight cone up to `solidBase`, then the bowl.
  const vee = shape.vSlope ? {
    r0: edge.radius,
    y0: edge.along,
    r: shape.rim * (shape.solidBase || 0.55),
  } : null;

  if (vee) { vee.y = vee.y0 + (vee.r - vee.r0) * shape.vSlope; }

  // The outside: from where the neck (or the cone) ends out to the rim.
  const outerFrom = vee ? vee.r : edge.radius;
  const outerFromY = vee ? vee.y : edge.along;
  const outerStart = bowlAngleAt(outerFrom, shape.rim, n);
  const outerDepth = (wallTop - outerFromY) / Math.pow(Math.cos(outerStart), 2 / n);

  /** The height of the outside at a radius, cone or bowl. */
  function outerAt(radius) {
    if (vee && radius <= vee.r) { return vee.y0 + (radius - vee.r0) * shape.vSlope; }
    return wallTop - outerDepth * Math.pow(Math.cos(bowlAngleAt(radius, shape.rim, n)), 2 / n);
  }

  // The inside: a wall one bead thick, down to a flat floor with a raised edge.
  const innerRim = shape.rim - wall;
  const floorR = shape.rim * (shape.floor || 0.33);
  // Keep the floor at least as thick as the wall.
  const floorY = Math.max(edge.along + wall, outerAt(floorR) + 1.6 * lipR);
  const platformY = floorY + shape.rim * (shape.floorStep || 0);

  // With a V base, the inside has a matching line.
  if (vee) {
    vee.ri = vee.r - 0.53 * wall;
    vee.yi = vee.y + 0.85 * wall;
  }

  const innerFrom = vee ? vee.ri : floorR;
  const innerFromY = vee ? vee.yi : floorY;
  const innerStart = bowlAngleAt(innerFrom, innerRim, n);
  const innerDepth = (wallTop - innerFromY) / Math.pow(Math.cos(innerStart), 2 / n);

  return {
    lipR: lipR, wallTop: wallTop, n: n, vee: vee, outerAt: outerAt,
    outerStart: outerStart, outerDepth: outerDepth,
    innerRim: innerRim, innerStart: innerStart, innerDepth: innerDepth,
    floorR: floorR, floorY: floorY, platformY: platformY,
  };
}

/** The bowl: a shell, not a surface. */
function bowlCupProfile(shape) {
  const b = bowlOf(shape);
  const points = [];
  const CONE_STEPS = 8;

  // 1a. The straight cone, when there is one.
  if (b.vee) {
    for (let i = 0; i < CONE_STEPS; i++) {
      const t = i / CONE_STEPS;
      points.push(new THREE.Vector2(
        b.vee.r0 + (b.vee.r - b.vee.r0) * t,
        b.vee.y0 + (b.vee.y - b.vee.y0) * t
      ));
    }
    points.outerLine = points.length;
  }

  // 1b. Up the outside of the bowl.
  for (let i = 0; i <= PROFILE_STEPS; i++) {
    const theta = b.outerStart + (Math.PI / 2 - b.outerStart) * (i / PROFILE_STEPS);

    points.push(bowlPoint(shape.rim, b.outerDepth, b.wallTop, b.n, theta));
  }

  // 2. Over the rim, about a centre one bead-radius inside it.
  points.rimFrom = points.length - 1;

  for (let i = 1; i <= LIP_STEPS; i++) {
    const angle = (i / LIP_STEPS) * Math.PI;

    points.push(new THREE.Vector2(
      shape.rim - b.lipR + b.lipR * Math.cos(angle),
      b.wallTop + b.lipR * Math.sin(angle)
    ));
  }

  points.rimTo = points.length - 1;

  // 3a. Back down the inside of the bowl.
  for (let i = 1; i <= PROFILE_STEPS; i++) {
    const theta = Math.PI / 2 - (Math.PI / 2 - b.innerStart) * (i / PROFILE_STEPS);

    points.push(bowlPoint(b.innerRim, b.innerDepth, b.wallTop, b.n, theta));
  }

  // 3b. And down the inside cone to the floor.
  if (b.vee) {
    points.innerLine = points.length - 1;

    for (let i = 1; i <= CONE_STEPS; i++) {
      const t = i / CONE_STEPS;
      points.push(new THREE.Vector2(
        b.vee.ri + (b.floorR - b.vee.ri) * t,
        b.vee.yi + (b.floorY - b.vee.yi) * t
      ));
    }
  }

  // 4. Up the small raised edge and across the flat floor to the axis.
  const rise = b.platformY - b.floorY;

  if (rise > 0) {
    points.push(new THREE.Vector2(b.floorR - rise * 0.15, b.floorY + rise * 0.7));
    points.push(new THREE.Vector2(b.floorR - rise * 0.6, b.platformY));
  }

  points.push(new THREE.Vector2(0, b.platformY));

  return points;
}

// The black carbon washer

/** Whether a washer colour is the woven carbon disc. */
function isWovenWasher(hex) {
  return finishOf('washer_hex', hex) === 'weave';
}

/** A 2x2 twill weave, drawn once onto a canvas. */
function carbonTexture() {
  const size = 256;
  const cell = 16;
  const canvas = document.createElement('canvas');
  canvas.width = size;
  canvas.height = size;

  const ctx = canvas.getContext('2d');

  for (let row = 0; row < size / cell; row++) {
    for (let col = 0; col < size / cell; col++) {
      const x = col * cell;
      const y = row * cell;
      const across = (col + row) % 4 < 2;
      const shade = across
        ? ctx.createLinearGradient(x, y, x, y + cell)
        : ctx.createLinearGradient(x, y, x + cell, y);

      shade.addColorStop(0, '#0C0D0F');
      shade.addColorStop(0.5, across ? '#4A4E55' : '#3A3D43');
      shade.addColorStop(1, '#0C0D0F');

      ctx.fillStyle = shade;
      ctx.fillRect(x, y, cell, cell);
    }
  }

  const texture = new THREE.CanvasTexture(canvas);
  texture.wrapS = THREE.RepeatWrapping;
  texture.wrapT = THREE.RepeatWrapping;
  texture.repeat.set(2, 2);
  texture.colorSpace = THREE.SRGBColorSpace;
  texture.anisotropy = 4;

  return texture;
}

// A clear-coated weave on the face, plain black on the edge.
const carbonFaceMaterial = new THREE.MeshPhysicalMaterial({
  color: 0xFFFFFF, map: carbonTexture(), roughness: 0.42, metalness: 0.12,
  clearcoat: 0.55, clearcoatRoughness: 0.28,
});
const carbonEdgeMaterial = new THREE.MeshPhysicalMaterial({
  color: 0x18191B, roughness: 0.55, metalness: 0.1,
});

/** How thick the woven disc is, as a fraction of its radius. */
const WOVEN_THICKNESS = 0.07;

/** The woven disc, standing on the floor of the cup. */
function wovenWasherGeometry(shape) {
  const size = washerSize(shape, true);
  const geometry = new THREE.CylinderGeometry(size.outer, size.outer, size.bossHeight, ROUND_STEPS);

  geometry.translate(0, size.seat + size.bossHeight / 2, 0);

  return geometry;
}

// Building one diabolo

/** Everything rebuilt when the brand or the model changes. */
let parts = [];

/** One lathed part, mirrored into both cups. */
function addPart(points, material, gap) {
  const geometry = Array.isArray(points)
    ? new THREE.LatheGeometry(points, ROUND_STEPS)
    : points;

  [1, -1].forEach(function (side) {
    const mesh = new THREE.Mesh(geometry.clone(), material);
    mesh.rotation.z = -side * Math.PI / 2;
    mesh.position.x = side * gap / 2;
    diabolo.add(mesh);
    parts.push(mesh);
  });

  geometry.dispose();
}

function buildDiabolo(brandKey, modelKey) {
  parts.forEach(function (part) {
    diabolo.remove(part);
    part.geometry.dispose();
  });
  parts = [];

  const brand = brandOf(brandKey);
  const model = modelOf(brandKey, modelKey);
  const shape = shapeFor(brandKey, modelKey);

  // The axle sets how far apart the cups sit.
  const type = axleTypeOf(state.axle_hex);
  const gap = AXLE_GAPS[type] || AXLE_GAPS.fixed;

  buildAxle(type, gap);

  const woven = isWovenWasher(state.washer_hex);

  // The rounded diabolo: a neck in the hub colour, then the bowl.
  if (isBowl(shape)) {
    addPart(bowlHubProfile(shape), hubMaterial, gap);
    addBowlCup(shape, gap);

    // Carbon disc on a Diabolo Design, a moulded washer on a Taibolo.
    if (model.parts.indexOf('washer') !== -1) {
      if (woven) {
        addPart(wovenWasherGeometry(shape), [carbonEdgeMaterial, carbonFaceMaterial, carbonEdgeMaterial], gap);
      } else {
        addPart(washerProfile(shape), washerMaterial, gap);
      }
      addPart(nutProfile(shape, woven), nutMaterial, gap);
    }

    return;
  }

  addPart(hubProfile(shape), hubMaterial, gap);

  // Only the models that carry one.
  if (shape.ring !== null && model.parts.indexOf('ring') !== -1) {
    addPart(ringProfile(shape), ringMaterial, gap);
  }

  addPart(cupProfile(shape), cupMaterial, gap);

  if (model.parts.indexOf('washer') !== -1) {
    if (woven) {
      addPart(wovenWasherGeometry(shape), [carbonEdgeMaterial, carbonFaceMaterial, carbonEdgeMaterial], gap);
    } else {
      addPart(washerProfile(shape), washerMaterial, gap);
    }
    addPart(nutProfile(shape, woven), nutMaterial, gap);
  }
}

// The axle

/** The silhouette of one half of an axle, from the middle outward. */
function axleProfile(type, gap) {
  const half = gap / 2;
  const waist = AXLE_RADIUS * (type === 'bearing' ? 0.92 : 0.62);
  const flange = AXLE_RADIUS * (type === 'bearing' ? 1.05 : 1.35);
  const points = [];

  if (type === 'bearing') {
    // Almost a barrel: a race at each end and a slight step between.
    points.push(new THREE.Vector2(0, 0));
    points.push(new THREE.Vector2(waist, 0));
    points.push(new THREE.Vector2(waist, half * 0.55));
    points.push(new THREE.Vector2(flange, half * 0.62));
    points.push(new THREE.Vector2(flange, half * 0.95));
    points.push(new THREE.Vector2(flange * 0.86, half));
    points.push(new THREE.Vector2(0, half));

    return points;
  }

  // The spool.
  points.push(new THREE.Vector2(0, 0));
  points.push(new THREE.Vector2(waist, 0));

  const STEPS = 18;
  for (let i = 1; i <= STEPS; i++) {
    const t = i / STEPS;
    points.push(new THREE.Vector2(
      waist + (flange - waist) * Math.pow(t, 2.1),
      half * 0.88 * t
    ));
  }

  // The flat face the cup's hub seats against.
  points.push(new THREE.Vector2(flange, half));
  points.push(new THREE.Vector2(0, half));

  return points;
}

/** How much of each half of the axle, from the middle out, is bare metal. */
const AXLE_WAIST_SHARE = 0.36;

/** One region of the axle's outline: the bright waist or the anodised flange beyond it. */
function axleRegion(type, gap, region) {
  const points = axleProfile(type, gap);
  const cut = (gap / 2) * AXLE_WAIST_SHARE;
  let radius = points[1].x;

  for (let i = 1; i < points.length - 1; i++) {
    const below = points[i];
    const above = points[i + 1];

    if (below.y <= cut && above.y >= cut && above.y > below.y) {
      radius = below.x + (above.x - below.x) * ((cut - below.y) / (above.y - below.y));
      break;
    }
  }

  if (region === 'waist') {
    const kept = points.filter(function (p) { return p.y < cut; });
    kept.push(new THREE.Vector2(radius, cut));

    return kept;
  }

  const kept = [new THREE.Vector2(radius, cut)];
  points.forEach(function (p) { if (p.y > cut) { kept.push(p); } });

  return kept;
}

let axleParts = [];

function buildAxle(type, gap) {
  axleParts.forEach(function (part) {
    diabolo.remove(part);
    part.geometry.dispose();
  });
  axleParts = [];

  // Diabolo Design axle: a plain silver rod running into each neck.
  if (type.indexOf('rod-') === 0) {
    const tuck = 0.02;
    const rod = new THREE.Mesh(
      new THREE.CylinderGeometry(AXLE_RADIUS, AXLE_RADIUS, gap + 2 * tuck, ROUND_STEPS),
      axleWaistMaterial
    );

    rod.rotation.z = Math.PI / 2;
    diabolo.add(rod);
    axleParts.push(rod);

    return;
  }

  [
    { region: 'waist', material: axleWaistMaterial },
    { region: 'flange', material: axleMaterial },
  ].forEach(function (piece) {
    const geometry = new THREE.LatheGeometry(
      axleRegion(type, gap, piece.region), ROUND_STEPS
    );

    [1, -1].forEach(function (side) {
      const mesh = new THREE.Mesh(geometry.clone(), piece.material);
      mesh.rotation.z = -side * Math.PI / 2;
      diabolo.add(mesh);
      axleParts.push(mesh);
    });

    geometry.dispose();
  });
}

// The handsticks and the string (FR21)

/** How far below the diabolo the sticks are laid out. */
const KIT_DROP = 0.88;

/** How far apart the two sticks lie. */
const KIT_SPREAD = 0.30;

const STICK_LENGTH = 0.86;
const STICK_TIP_R = 0.0145;
const STICK_HANDLE_R = 0.0235;

// A handstick: shaft, grip and ferrule.
const STICK_BANDS = [
  { from: 0.000, to: 0.040, trim: true },
  { from: 0.040, to: 0.105, trim: false },
  { from: 0.105, to: 0.165, trim: true },
  { from: 0.165, to: 0.580, trim: false },
  { from: 0.580, to: 1.000, trim: true },
];

/** The stick's radius a fraction of the way from its tip to its grip. */
function stickRadius(along) {
  return STICK_TIP_R + (STICK_HANDLE_R - STICK_TIP_R) * along;
}

[1, -1].forEach(function (side) {
  STICK_BANDS.forEach(function (band) {
    // Rotated a quarter turn about Z, so the cylinder lies along X.
    const piece = new THREE.Mesh(
      new THREE.CylinderGeometry(
        stickRadius(band.to),
        stickRadius(band.from),
        (band.to - band.from) * STICK_LENGTH,
        20
      ),
      band.trim ? stickTrimMaterial : stickMaterial
    );

    piece.rotation.z = Math.PI / 2;
    piece.position.set(
      STICK_LENGTH * (0.5 - (band.from + band.to) / 2),
      -KIT_DROP,
      side * KIT_SPREAD / 2
    );
    kit.add(piece);
  });
});

// The string, tied to each stick tip and sagging between them.
const STRING_TIP = STICK_LENGTH / 2;

/** How far the string hangs, and how far it swings clear of the sticks. */
const STRING_SAG = 0.58;
const STRING_OUT = 0.15;
const STRING_STEPS = 56;

/** How deeply the curve hangs, as the argument to cosh at its ends. */
const STRING_HANG = 1.45;

/**
 * The string, tied to both stick tips and left to hang.
 *
 * @return {Array} the points the tube is swept along
 */
function stringPoints() {
  const edge = Math.cosh(STRING_HANG);
  const points = [];

  for (let i = 0; i <= STRING_STEPS; i++) {
    // Runs -1 to 1, so the middle of the span is zero.
    const t = -1 + (2 * i) / STRING_STEPS;
    // Nought at both tips, one at the lowest point of the loop.
    const drop = (edge - Math.cosh(STRING_HANG * t)) / (edge - 1);

    points.push(new THREE.Vector3(
      STRING_TIP + STRING_OUT * drop,
      -KIT_DROP - STRING_SAG * drop,
      -t * KIT_SPREAD / 2
    ));
  }

  return points;
}

kit.add(new THREE.Mesh(
  new THREE.TubeGeometry(
    new THREE.CatmullRomCurve3(stringPoints()), 160, 0.0135, 12, false
  ),
  stringMaterial
));


// Applying a design (FR22)

const caption = document.getElementById('caption');
const blurb = document.getElementById('brand-blurb');

function brandOf(key) {
  return BRANDS.find(function (b) { return b.key === key; }) || BRANDS[0];
}

/** One model of one brand, falling back to that brand's first. */
function modelOf(brandKey, modelKey) {
  const models = brandOf(brandKey).models;

  return models.find(function (m) { return m.key === modelKey; }) || models[0];
}

/** A model's shape: the brand's shape with the model's overrides. */
function shapeFor(brandKey, modelKey) {
  const model = modelOf(brandKey, modelKey);
  // A model may borrow another's shape (Falcon uses Magforce's).
  const borrowed = model.shapeFrom ? (modelOf(brandKey, model.shapeFrom).shape || {}) : {};

  return Object.assign({}, brandOf(brandKey).shape, borrowed, model.shape || {});
}

/** The cup colours on offer: the model's own range, else the brand's. */
function cupsOf() {
  return modelOf(state.brand, state.model).cups || brandOf(state.brand).cups;
}

/** Whether the cups come only in that range, with no free picker. */
function cupsFixed() {
  return !!(modelOf(state.brand, state.model).fixedCups || brandOf(state.brand).fixedCups);
}

/** Whether the chosen diabolo has a given part at all. */
function modelHas(part) {
  return modelOf(state.brand, state.model).parts.indexOf(part) !== -1;
}

/** Put the current state on the model. */
function apply(rebuild) {
  const brand = brandOf(state.brand);
  const model = modelOf(state.brand, state.model);

  if (rebuild) { buildDiabolo(brand.key, model.key); }

  dress(cupMaterial, state.cup_hex, finishOf('cup_hex', state.cup_hex));
  // Whatever the cup's finish, its solid base is plain moulded plastic.
  dress(cupBaseMaterial, state.cup_hex, 'plastic');
  dress(cupLineMaterial, state.cup_hex, 'plastic');

  // The Falcon's patterned cup is repainted in the chosen colour.
  if (shapeFor(state.brand, state.model).pattern) {
    paintPattern(state.cup_hex, shapeFor(state.brand, state.model));
  }
  cupLineMaterial.color.multiplyScalar(0.72);
  dress(axleMaterial, state.axle_hex, finishOf('axle_hex', state.axle_hex));
  dress(hubMaterial, state.hub_hex, finishOf('hub_hex', state.hub_hex));

  // On rounded diabolos the hub is a shade darker than the chosen colour.
  if (brand.hubShade) { hubMaterial.color.multiplyScalar(brand.hubShade); }

  // Glossy on rounded diabolos unless the model says otherwise; never on translucent cups.
  const shape = shapeFor(state.brand, state.model);

  if (isBowl(shape) && shape.gloss !== false && finishOf('cup_hex', state.cup_hex) !== 'translucent') {
    [cupMaterial, cupBaseMaterial].forEach(function (m) { Object.assign(m, BOWL_GLOSS); m.needsUpdate = true; });
  }
  dress(ringMaterial, state.ring_hex, finishOf('ring_hex', state.ring_hex));
  dress(washerMaterial, state.washer_hex, finishOf('washer_hex', state.washer_hex));
  stringMaterial.color.set(state.string_hex);
  dress(stickMaterial, state.stick_hex, finishOf('stick_hex', state.stick_hex));

  caption.textContent = brand.name + ' · ' + model.name;
  blurb.textContent = brand.blurb;

  paintSwatches();
  paintShops();
  writeForm();
  writeAddress();
}

// The controls beside it

// Colourable parts, listed from the outside inwards.
const FIELDS = {
  cup_hex: { part: 'cup', row: 'row-cup', list: 'cup-swatches', label: 'name-cup' },
  ring_hex: { part: 'ring', row: 'row-ring', list: 'ring-swatches', label: 'name-ring' },
  hub_hex: { part: 'hub', row: 'row-hub', list: 'hub-swatches', label: 'name-hub' },
  washer_hex: { part: 'washer', row: 'row-washer', list: 'washer-swatches', label: 'name-washer' },
  axle_hex: { part: 'axle', row: 'row-axle', list: 'axle-swatches', label: 'name-axle' },
  string_hex: { part: 'string', row: 'row-string', list: 'string-swatches', label: 'name-string' },
  stick_hex: { part: 'stick', row: 'row-stick', list: 'stick-swatches', label: 'name-stick' },
};

const AXLES = @json($axles);
const STRINGS = @json($strings);
const HUBS = @json($hubs);
const RINGS = @json($rings);
const WASHERS = @json($washers);
const STICKS = @json($sticks);

const PALETTES = {
  axle_hex: AXLES,
  hub_hex: HUBS,
  ring_hex: RINGS,
  washer_hex: WASHERS,
  string_hex: STRINGS,
  stick_hex: STICKS,
};

/** The parts a brand may carry its own list of. */
const OWN_LISTS = { hub_hex: 'hubs', washer_hex: 'washers', axle_hex: 'axles' };

/** A brand's own list for a part, or null when it uses the shared one. */
function ownList(field) {
  const key = OWN_LISTS[field];
  const brand = brandOf(state.brand);

  if (!key || !brand[key]) { return null; }

  return field === 'axle_hex' ? brand.axles.concat(importedAxles(brand)) : brand[key];
}

/** Axles imported from other brands via `importAxlesFrom`. */
function importedAxles(brand) {
  if (!brand.importAxlesFrom) { return []; }

  const types = (brand.axles || []).map(function (a) { return a.type; });
  const sources = [].concat(brand.importAxlesFrom);

  // Each source brand's own axles, never what it imports in turn.
  return sources.reduce(function (all, key) {
    const source = BRANDS.find(function (b) { return b.key === key; });

    if (!source) { return all; }

    return all.concat((source.axles || [])
      .filter(function (a) { return types.indexOf(a.type) === -1; })
      .map(function (a) {
        return Object.assign({}, a, { default: false, importedFrom: source.name, from: source.key });
      }));
  }, []);
}

// Where to buy

/** What each part is called in the list, in the order it is listed. */
const PART_NAMES = {
  cup_hex: 'Cups', ring_hex: 'Stability rings', hub_hex: 'Hubs',
  washer_hex: 'Washers', axle_hex: 'Axle', string_hex: 'String', stick_hex: 'Handsticks',
};

function paintShops() {
  const list = document.getElementById('buy-list');
  if (!list) { return; }

  const chosen = brandOf(state.brand);
  const model = modelOf(state.brand, state.model);
  const groups = {};
  const order = [];

  Object.keys(PART_NAMES).forEach(function (field) {
    if (!FIELDS[field] || !modelHas(FIELDS[field].part)) { return; }

    const swatch = (swatchesFor(field) || []).find(function (s) {
      return s.hex.toUpperCase() === String(state[field]).toUpperCase();
    });
    const key = swatch && swatch.from ? swatch.from : chosen.key;

    if (!groups[key]) { groups[key] = []; order.push(key); }

    groups[key].push({
      part: PART_NAMES[field],
      // A colour picked freely rather than from the list may not be sold.
      choice: swatch ? swatch.name : 'custom colour',
      custom: !swatch,
    });
  });

  // The chosen brand first, then any brand a part was borrowed from.
  order.sort(function (a, b) { return (a === chosen.key ? -1 : 0) - (b === chosen.key ? -1 : 0); });

  list.textContent = '';

  order.forEach(function (key) {
    const brand = brandOf(key);
    const row = document.createElement('div');
    row.className = 'buy-row';

    const info = document.createElement('div');
    info.className = 'buy-info';

    const name = document.createElement('div');
    name.className = 'buy-brand';
    name.textContent = brand.name + (key === chosen.key ? ' ' + model.name : '');

    const origin = document.createElement('span');
    origin.className = 'buy-origin';
    origin.textContent = brand.origin;
    name.appendChild(origin);

    const parts = document.createElement('div');
    parts.className = 'buy-parts';
    parts.textContent = groups[key].map(function (p) {
      return p.part + ' (' + p.choice + ')';
    }).join(' · ');

    info.appendChild(name);
    info.appendChild(parts);

    if (groups[key].some(function (p) { return p.custom; })) {
      const warn = document.createElement('div');
      warn.className = 'buy-warn';
      warn.textContent = 'A custom colour is not in this brand\'s range and may not be sold.';
      info.appendChild(warn);
    }

    row.appendChild(info);

    if (brand.shop && brand.shop.url) {
      const link = document.createElement('a');
      link.className = 'btn btn-ghost btn-sm';
      link.href = brand.shop.url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = 'Buy from ' + brand.shop.name + ' \u2197';
      row.appendChild(link);
    }

    list.appendChild(row);
  });
}

/** A colour in CIE Lab, where equal distances look equally different. */
function toLab(hex) {
  const v = parseInt(String(hex).replace('#', ''), 16);
  const lin = [(v >> 16) & 255, (v >> 8) & 255, v & 255].map(function (c) {
    c /= 255;
    return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
  });

  const x = (0.4124 * lin[0] + 0.3576 * lin[1] + 0.1805 * lin[2]) / 0.95047;
  const y = (0.2126 * lin[0] + 0.7152 * lin[1] + 0.0722 * lin[2]);
  const z = (0.0193 * lin[0] + 0.1192 * lin[1] + 0.9505 * lin[2]) / 1.08883;
  const f = function (t) { return t > 0.008856 ? Math.cbrt(t) : 7.787 * t + 16 / 116; };

  return [116 * f(y) - 16, 500 * (f(x) - f(y)), 200 * (f(y) - f(z))];
}

/** Nearest colour in a list, matched by hue first. */
function nearestHex(hex, list) {
  const COLOURFUL = 10;
  const GREYISH = 20;

  const lch = function (h) {
    const lab = toLab(h);
    return [lab[0], Math.hypot(lab[1], lab[2]), (Math.atan2(lab[2], lab[1]) * 180 / Math.PI + 360) % 360];
  };

  const want = lch(hex);
  const colourful = want[1] >= COLOURFUL;
  let pool = list.filter(function (s) {
    const c = lch(s.hex)[1];
    return colourful ? c >= COLOURFUL : c < GREYISH;
  });

  if (!pool.length) { pool = list; }

  let best = pool[0].hex;
  let bestDistance = Infinity;

  pool.forEach(function (s) {
    const have = lch(s.hex);
    let turn = Math.abs(want[2] - have[2]);
    turn = Math.min(turn, 360 - turn);

    const d = colourful
      ? turn + 0.2 * Math.abs(want[0] - have[0]) + 0.1 * Math.abs(want[1] - have[1])
      : Math.abs(want[0] - have[0]) + 0.5 * have[1];

    if (d < bestDistance) { bestDistance = d; best = s.hex; }
  });

  return best;
}

/** Tell the user which colours were swapped after a brand or model change. */
function showSwapNote(changes, brand) {
  const note = document.getElementById('swap-note');
  if (!note) { return; }

  // Same-name colours swap silently.
  const worth = changes.filter(function (c) { return c.from !== c.to; });

  if (!worth.length) {
    note.hidden = true;
    return;
  }

  const pickable = !cupsFixed() && worth.some(function (c) { return c.part === 'Cups'; });

  note.textContent = worth.map(function (c) {
    return c.part + ': ' + c.from + ' is not made by ' + brand.name + ', so the closest colour, ' + c.to + ', was chosen.';
  }).join(' ') + (pickable ? ' Use the + picker to choose your own colour instead.' : '');
  note.hidden = false;
}

/** A colour's name in any list it appears in, or its hex code. */
function colourName(hex) {
  const lists = [AXLES, HUBS, RINGS, WASHERS, STRINGS, STICKS];

  BRANDS.forEach(function (b) {
    lists.push(b.cups || [], b.hubs || [], b.washers || [], b.axles || []);
    (b.models || []).forEach(function (m) { lists.push(m.cups || []); });
  });

  for (let i = 0; i < lists.length; i++) {
    const found = lists[i].find(function (s) { return s.hex.toUpperCase() === String(hex).toUpperCase(); });
    if (found) { return found.name; }
  }

  return String(hex).toUpperCase();
}

function swatchesFor(field) {
  // Cups use the brand's range; other parts share one range unless the brand has its own.
  if (field === 'cup_hex') { return cupsOf(); }

  return ownList(field) || PALETTES[field];
}

function inList(list, hex) {
  return list.some(function (s) { return s.hex.toUpperCase() === String(hex).toUpperCase(); });
}

/** Keep hub, washer and axle within the brand's parts, as the server does. */
function settleParts() {
  const brand = brandOf(state.brand);
  const changes = [];

  // On a brand or model change, swap unavailable cup and hub colours for the closest one.
  if (!inList(cupsOf(), state.cup_hex)) {
    const was = state.cup_hex;
    state.cup_hex = nearestHex(was, cupsOf());
    changes.push({ part: 'Cups', from: colourName(was), to: colourName(state.cup_hex) });
  }

  if (modelHas('hub')) {
    const hubs = ownList('hub_hex') || PALETTES.hub_hex;

    if (!inList(hubs, state.hub_hex)) {
      const was = state.hub_hex;
      state.hub_hex = nearestHex(was, hubs);
      changes.push({ part: 'Hubs', from: colourName(was), to: colourName(state.hub_hex) });
    }
  }

  showSwapNote(changes, brand);

  Object.keys(OWN_LISTS).forEach(function (field) {
    const list = ownList(field);

    if (list) {
      if (inList(list, state[field])) { return; }

      const marked = list.find(function (s) { return s.default; });

      if (marked) {
        state[field] = marked.hex;
      } else if (inList(list, state.cup_hex)) {
        state[field] = state.cup_hex.toUpperCase();
      } else {
        state[field] = list[0].hex;
      }
    } else if (field === 'axle_hex' && axleTypeOf(state.axle_hex).indexOf('rod-') === 0) {
      // Silver rods are Diabolo Design only; other brands go back to their own axle.
      state.axle_hex = AXLES[0].hex;
    }
  });
}

// Swatches shaped like the part they colour

const SVG_NS = 'http://www.w3.org/2000/svg';

/** One SVG element with its attributes set. */
function svgNode(name, attrs) {
  const node = document.createElementNS(SVG_NS, name);

  Object.keys(attrs).forEach(function (key) { node.setAttribute(key, attrs[key]); });

  return node;
}

/** A filled shape with a hairline edge. */
function solid(name, attrs, fill) {
  return svgNode(name, Object.assign({
    fill: fill, stroke: 'rgba(255,255,255,0.26)', 'stroke-width': 0.6,
  }, attrs));
}

/** The same colour, mixed towards black or towards white. */
function tone(hex, amount) {
  const value = parseInt(String(hex).replace('#', ''), 16);

  if (!isFinite(value)) { return hex; }

  const towards = amount < 0 ? 0 : 255;
  const mix = Math.abs(amount);
  const channels = [16, 8, 0].map(function (shift) {
    const channel = (value >> shift) & 255;

    return Math.round(channel + (towards - channel) * mix);
  });

  return 'rgb(' + channels.join(',') + ')';
}

/** How each part is drawn, on a 32 by 32 square. */
const PART_ICONS = {
  // Side view of the cup profile.
  cup: function (face, away, lit, swatch) {
    // A Falcon cup: frost, with the colour in its lower part.
    if (swatch.finish === 'falcon') {
      return [
        solid('path', { d: 'M4 14.2 L8.5 13.2 C10 7.5 16 4 25 4 L25 28 C16 28 10 24.5 8.5 18.8 L4 17.8 Z' }, '#E9EDF0'),
        svgNode('path', { d: 'M4 14.2 L8.5 13.2 C9.5 10 11.5 8 14 6.6 L14 25.4 C11.5 24 9.5 22 8.5 18.8 L4 17.8 Z', fill: face }),
        svgNode('path', { d: 'M14 9 L18 7.6 L18 11 Z M14 23 L18 24.4 L18 21 Z', fill: face }),
        solid('path', { d: 'M25 4 L28 5.4 L28 26.6 L25 28 Z' }, '#DCE1E4'),
      ];
    }

    // The rounded diabolo's bowl, neck to the left.
    if (isBowl(shapeFor(state.brand, state.model))) {
      return [
        solid('path', { d: 'M4 14.2 L8.5 13.2 C10 7.5 16 4 25 4 L25 28 C16 28 10 24.5 8.5 18.8 L4 17.8 Z' }, face),
        solid('path', { d: 'M25 4 L28 5.4 L28 26.6 L25 28 Z' }, away),
      ];
    }

    return [
      solid('path', { d: 'M6 13 C13 12.2 21 8 25 4 L25 28 C21 24 13 19.8 6 19 Z' }, face),
      solid('path', { d: 'M25 4 L28 5.4 L28 26.6 L25 28 Z' }, away),
    ];
  },
  // A band round the narrow end, seen a little from above.
  ring: function (face, away) {
    return [
      solid('path', { d: 'M4 11 L4 21.5 C4 24.6 28 24.6 28 21.5 L28 11 Z' }, face),
      solid('ellipse', { cx: 16, cy: 11, rx: 12, ry: 3.4 }, away),
    ];
  },
  // A shallow cone standing on its own base.
  hub: function (face, away) {
    return [
      solid('ellipse', { cx: 16, cy: 22, rx: 12.5, ry: 3.6 }, away),
      solid('path', { d: 'M3.5 22 C6 14.5 10.5 10 16 10 C21.5 10 26 14.5 28.5 22 Z' }, face),
    ];
  },
  // Underside: a disc with the nut on it.
  washer: function (face, away, lit, swatch) {
    // The woven carbon disc: a twill drawn as a few diagonal tows.
    if (swatch.finish === 'weave') {
      const tows = [];

      [-6, -2, 2, 6].forEach(function (shift) {
        tows.push(svgNode('path', {
          d: 'M' + (13 + shift) + ' 12 L' + (19 + shift) + ' 23',
          stroke: '#4A4E54', 'stroke-width': 1.6, 'stroke-linecap': 'round',
        }));
      });

      return [
        solid('ellipse', { cx: 16, cy: 19, rx: 12.5, ry: 7.5 }, '#0E0F10'),
        solid('ellipse', { cx: 16, cy: 17.5, rx: 12.5, ry: 7.5 }, face),
      ].concat(tows, [
        solid('circle', { cx: 16, cy: 17.5, r: 3.2 }, '#9FA3A6'),
        solid('circle', { cx: 16, cy: 17.5, r: 1.4 }, '#5F6367'),
      ]);
    }

    return [
      solid('ellipse', { cx: 16, cy: 20, rx: 12.5, ry: 7.5 }, away),
      solid('ellipse', { cx: 16, cy: 17.5, rx: 12.5, ry: 7.5 }, face),
      solid('circle', { cx: 16, cy: 17.5, r: 3.6 }, '#9FA3A6'),
      solid('circle', { cx: 16, cy: 17.5, r: 1.6 }, '#5F6367'),
    ];
  },
  // A turned spool: two flared ends about a waist, with the bore through the middle of it.
  axle: function (face, away, lit, swatch) {
    // A plain silver rod, drawn longer for a longer axle.
    if (String(swatch.type || '').indexOf('rod-') === 0) {
      // Rod icons drawn to scale.
      const length = AXLE_GAPS[swatch.type] * ROD_ICON_SCALE;
      const x = 16 - length / 2;

      return [
        solid('rect', { x: x - 2.5, y: 9, width: 2.5, height: 14, rx: 1 }, '#55585C'),
        solid('rect', { x: x + length, y: 9, width: 2.5, height: 14, rx: 1 }, '#55585C'),
        solid('rect', { x: x, y: 13, width: length, height: 6, rx: 1 }, face),
        svgNode('rect', { x: x, y: 13.6, width: length, height: 1.6, fill: lit }),
      ];
    }

    return [
      solid('ellipse', { cx: 16, cy: 24, rx: 10.5, ry: 2.8 }, away),
      solid('path', { d: 'M5.5 8 C7.5 13 12 14.4 12 16 C12 17.6 7.5 19 5.5 24 L26.5 24 C24.5 19 20 17.6 20 16 C20 14.4 24.5 13 26.5 8 Z' }, face),
      solid('path', { d: 'M11.4 13.4 C12.3 14.6 12.3 17.4 11.4 18.6 L20.6 18.6 C19.7 17.4 19.7 14.6 20.6 13.4 Z' }, '#C3C7CA'),
      solid('ellipse', { cx: 16, cy: 8, rx: 10.5, ry: 2.8 }, lit),
      solid('ellipse', { cx: 16, cy: 8, rx: 3.6, ry: 1.5 }, '#14161A'),
    ];
  },
  // Stick icon: coloured shaft with the standard grip and ferrule.
  stick: function (face) {
    const trim = '#E8E7E2';

    return [
      solid('path', { d: 'M4 27.5 L7.5 24 L11 27.5 L7.5 31 Z' }, trim),
      solid('path', { d: 'M6.5 25.5 L9.5 22.5 L13 26 L10 29 Z' }, face),
      solid('path', { d: 'M9 23 L12 20 L15.5 23.5 L12.5 26.5 Z' }, trim),
      solid('path', { d: 'M11.5 20.5 L21 11 L24.5 14.5 L15 24 Z' }, face),
      solid('path', { d: 'M20.5 11.5 L28 4 L31.5 7.5 L24 15 Z' }, trim),
    ];
  },
  // A length of it, laid in the loose curve a string falls into.
  string: function (face) {
    return [
      svgNode('path', {
        d: 'M3.5 21.5 C9 9.5 14 27 19 15 C22 7.5 26 9.5 29 13.5',
        fill: 'none', stroke: face, 'stroke-width': 3, 'stroke-linecap': 'round',
      }),
    ];
  },
};

/** Pixels per unit (100mm) for the rod icons: 1.6px per mm. */
const ROD_ICON_SCALE = 160;

/** One swatch's picture, in the colour that swatch offers. */
function partIcon(part, hex, swatch) {
  const svg = svgNode('svg', { viewBox: '0 0 32 32', 'aria-hidden': 'true', focusable: 'false' });
  const draw = PART_ICONS[part];
  const shapes = draw
    ? draw(hex, tone(hex, -0.34), tone(hex, 0.18), swatch || {})
    : [solid('circle', { cx: 16, cy: 16, r: 12 }, hex)];

  shapes.forEach(function (shape) { svg.appendChild(shape); });

  // Translucent cups are drawn slightly see-through in the swatch.
  if (swatch && swatch.finish === 'translucent') { svg.style.opacity = '0.72'; }

  return svg;
}

/** Draw one row of swatches, plus a free colour picker. */
function drawSwatches(field) {
  const row = document.getElementById(FIELDS[field].list);
  row.textContent = '';

  const all = swatchesFor(field);

  all.filter(function (s) { return !s.importedFrom; }).forEach(function (swatch) {
    row.appendChild(swatchChip(field, swatch));
  });

  // Imported axles sit behind an "Import" button, grouped by brand.
  const imported = all.filter(function (s) { return s.importedFrom; });

  if (imported.length) {
    const open = importOpen || inList(imported, state[field]);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'import-toggle';
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    const names = imported
      .map(function (s) { return s.importedFrom; })
      .filter(function (name, i, list) { return list.indexOf(name) === i; });

    toggle.textContent = open
      ? 'Hide imported axles'
      : '+ Import from ' + names.join(' & ');
    toggle.addEventListener('click', function () {
      importOpen = !open;
      drawSwatches(field);
      paintSwatches();
    });
    row.appendChild(toggle);

    // One box per brand the axles come from, named after it.
    if (open) {
      names.forEach(function (name) {
        const group = document.createElement('div');
        group.className = 'imported';

        const label = document.createElement('span');
        label.className = 'imported-label';
        label.textContent = name + ' axles';
        group.appendChild(label);

        imported
          .filter(function (s) { return s.importedFrom === name; })
          .forEach(function (swatch) { group.appendChild(swatchChip(field, swatch)); });

        row.appendChild(group);
      });
    }
  }

  // No free colour picker for brands with their own list or fixed cups.
  if (ownList(field) || (field === 'cup_hex' && cupsFixed())) { return; }

  appendPicker(row, field);
}

/** Whether the imported axles are showing. */
let importOpen = false;

/** One swatch button, drawn as the part it colours. */
function swatchChip(field, swatch) {
    const chip = document.createElement('button');
    chip.type = 'button';
    chip.className = 'chip';
    chip.title = swatch.importedFrom ? swatch.name + ' (' + swatch.importedFrom + ')' : swatch.name;
    chip.setAttribute('aria-label', swatch.name);
    chip.dataset.hex = swatch.hex;
    // Built with DOM calls, not markup, so a colour is never parsed as HTML.
    chip.appendChild(partIcon(FIELDS[field].part, swatch.hex, swatch));
    chip.addEventListener('click', function () { choose(field, swatch.hex); });

    return chip;
}

/** The free colour picker at the end of a row. */
function appendPicker(row, field) {
  const picker = document.createElement('span');
  picker.className = 'picker';

  const input = document.createElement('input');
  input.type = 'color';
  input.value = state[field];
  input.setAttribute('aria-label', 'Any other colour');
  input.addEventListener('input', function () { choose(field, input.value.toUpperCase()); });

  const face = document.createElement('span');
  face.className = 'face';
  face.textContent = '+';

  picker.appendChild(input);
  picker.appendChild(face);
  row.appendChild(picker);
}

/** Mark whichever swatch matches, and name the colour above the row. */
function paintSwatches() {
  Object.keys(FIELDS).forEach(function (field) {
    // A part this model does not have is not offered.
    const holder = document.getElementById(FIELDS[field].row);
    if (holder) { holder.hidden = !modelHas(FIELDS[field].part); }

    const row = document.getElementById(FIELDS[field].list);
    let named = null;

    row.querySelectorAll('.chip').forEach(function (chip) {
      const same = chip.dataset.hex.toUpperCase() === state[field].toUpperCase();
      chip.classList.toggle('is-on', same);
      if (same) { named = chip.title; }
    });

    const picker = row.querySelector('input[type="color"]');
    if (picker) { picker.value = state[field]; }

    document.getElementById(FIELDS[field].label).textContent = named || state[field];
  });
}

function choose(field, hex) {
  state[field] = hex;

  // A colour chosen by hand replaces any note about a swapped colour.
  showSwapNote([], brandOf(state.brand));

  // Changing the axle rebuilds the model, as it changes the cup spacing.
  apply(field === 'axle_hex' || field === 'washer_hex');
}

/** The models of whichever brand is selected. */
function drawModels() {
  const holder = document.getElementById('models');
  holder.textContent = '';

  brandOf(state.brand).models.forEach(function (model) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'model-pick' + (model.key === state.model ? ' is-on' : '');
    button.textContent = model.name;
    button.dataset.model = model.key;

    button.addEventListener('click', function () {
      state.model = model.key;
      drawModels();
      // Changing the model redraws the swatches and rebuilds the model.
      settleParts();
      Object.keys(FIELDS).forEach(drawSwatches);
      apply(true);
    });

    holder.appendChild(button);
  });
}

document.getElementById('brands').addEventListener('click', function (event) {
  const button = event.target.closest('.brand-pick');
  if (!button) { return; }

  state.brand = button.dataset.brand;

  document.querySelectorAll('.brand-pick').forEach(function (other) {
    other.classList.toggle('is-on', other === button);
  });

  // Changing brand selects that brand's first model.
  state.model = brandOf(state.brand).models[0].key;
  drawModels();

  // A new brand brings a new range, so the swatches are redrawn.
  settleParts();
  Object.keys(FIELDS).forEach(drawSwatches);
  apply(true);
});

// Carrying the design around

function writeForm() {
  const form = {
    'f-brand': state.brand,
    'f-model': state.model,
    'f-cup': state.cup_hex,
    'f-axle': state.axle_hex,
    'f-hub': state.hub_hex,
    'f-ring': state.ring_hex,
    'f-washer': state.washer_hex,
    'f-string': state.string_hex,
    'f-stick': state.stick_hex,
  };

  Object.keys(form).forEach(function (id) {
    const field = document.getElementById(id);
    if (field) { field.value = form[id]; }
  });
}

/** Keep the address in step with the model. */
function writeAddress() {
  if (!window.history || !window.history.replaceState) { return; }

  const url = new URL(window.location.href);

  // Keep the saved design's URL unchanged.
  if (url.pathname.indexOf('/d/') !== -1) { return; }

  url.searchParams.set('brand', state.brand);
  url.searchParams.set('model', state.model);

  Object.keys(FIELDS).forEach(function (field) {
    url.searchParams.set(field, state[field]);
  });

  window.history.replaceState(null, '', url);
}

// The AI Colour Customiser (FR18, FR19)

const aiButton = document.getElementById('ai-go');
const aiOut = document.getElementById('ai-out');

if (aiButton) {
  const aiLabel = aiButton.querySelector('[data-label]');

  aiButton.addEventListener('click', async function () {
    const wanted = document.getElementById('ai-wanted').value.trim();
    const purpose = document.getElementById('ai-purpose').value;

    aiButton.disabled = true;
    aiLabel.textContent = 'Asking Gemini…';
    aiOut.hidden = true;
    aiOut.classList.remove('is-bad');

    try {
      const response = await fetch(@json(route('configurator.recommend')), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(Object.assign({
          wanted: wanted,
          purpose: purpose,
          brand: state.brand,
          model: state.model,
        }, state)),
      });

      const payload = await response.json().catch(function () { return {}; });

      if (!response.ok) {
        throw new Error(payload.message || 'The recommendation could not be generated.');
      }

      // FR19: apply the colours without moving the camera.
      state.cup_hex = payload.cup_hex;
      state.axle_hex = payload.axle_hex;
      state.string_hex = payload.string_hex;
      // The axle decides the gap, so the solid is rebuilt.
      apply(true);

      aiOut.textContent = payload.reason;
      aiOut.hidden = false;

      // Passed to the save form so the design records the recommendation.
      const carry = { 'f-ai-wanted': wanted, 'f-ai-purpose': purpose, 'f-ai-reason': payload.reason };
      Object.keys(carry).forEach(function (id) {
        const field = document.getElementById(id);
        if (field) { field.value = carry[id]; }
      });
    } catch (error) {
      aiOut.textContent = error.message;
      aiOut.classList.add('is-bad');
      aiOut.hidden = false;
    } finally {
      aiButton.disabled = false;
      aiLabel.textContent = 'Generate with Gemini';
    }
  });
}

// Viewing

/** The direction the camera looks from. */
const VIEW_FROM = new THREE.Vector3(0.30, 0.26, 1).normalize();

/** How much room to leave around the diabolo, as a multiple of its size. */
const PADDING = 1.12;

/** Put the camera where the whole thing fits. */
function frame() {
  const box = new THREE.Box3().setFromObject(subject);

  if (box.isEmpty()) { return; }

  const sphere = box.getBoundingSphere(new THREE.Sphere());

  const vertical = THREE.MathUtils.degToRad(camera.fov);
  const horizontal = 2 * Math.atan(Math.tan(vertical / 2) * camera.aspect);
  const narrower = Math.min(vertical, horizontal);

  const distance = (sphere.radius * PADDING) / Math.sin(narrower / 2);

  camera.position.copy(sphere.center).addScaledVector(VIEW_FROM, distance);
  camera.near = Math.max(0.05, distance - sphere.radius * 2);
  camera.far = distance + sphere.radius * 4;
  camera.updateProjectionMatrix();

  if (controls) {
    controls.target.copy(sphere.center);
    // Zoom limits.
    controls.minDistance = distance * 0.45;
    controls.maxDistance = distance * 2.4;
    controls.update();
  }
}

document.getElementById('reset-view').addEventListener('click', frame);

let spinning = false;

document.getElementById('spin-toggle').addEventListener('click', function () {
  spinning = !spinning;
  this.setAttribute('aria-pressed', spinning ? 'true' : 'false');
  this.textContent = spinning ? 'Stop' : 'Spin';
});

/** The backdrop follows the theme. */
function paintBackdrop() {
  const css = getComputedStyle(document.documentElement).getPropertyValue('--black-soft').trim();
  scene.background = new THREE.Color(css || '#141414');
}

paintBackdrop();

new MutationObserver(paintBackdrop).observe(document.documentElement, {
  attributes: true, attributeFilter: ['data-theme'],
});

function resize() {
  const width = canvas.clientWidth;
  const height = canvas.clientHeight;

  if (width === 0 || height === 0 || !renderer) { return; }

  camera.aspect = width / height;
  camera.updateProjectionMatrix();
  renderer.setSize(width, height, false);

  // Reframe the camera when the panel width changes.
  frame();
}

new ResizeObserver(resize).observe(canvas);

let last = performance.now();

function tick(now) {
  const delta = Math.min((now - last) / 1000, 0.1);
  last = now;

  if (spinning) { diabolo.rotation.x += delta * 2.4; }
  if (controls) { controls.update(); }
  if (renderer) { renderer.render(scene, camera); }

  requestAnimationFrame(tick);
}

// Start

drawModels();
Object.keys(FIELDS).forEach(drawSwatches);
apply(true);
resize();

if (renderer) { requestAnimationFrame(tick); }

// Tells the fallback below that the module ran.
window.__diahubConfiguratorReady = true;
</script>

<script>
/** What to say when the viewport stays empty. */
(function () {
  var WARN_AFTER = 12000;
  var GIVE_UP_AFTER = 60000;

  var started = Date.now();
  var stage = document.getElementById('stage');
  var notice = document.getElementById('stage-notice');
  var trouble = null;

  // Capture phase, because a failure to load a script does not bubble.
  window.addEventListener('error', function (event) {
    if (event.target && event.target.tagName === 'SCRIPT') {
      trouble = 'the browser could not fetch ' + (event.target.src || 'a script');
    } else if (event.message) {
      trouble = event.message;
    }
  }, true);

  window.addEventListener('unhandledrejection', function (event) {
    if (!trouble && event.reason) { trouble = String(event.reason.message || event.reason); }
  });

  function explain() {
    if (window.__diahubModuleStarted) {
      return 'The 3D model could not be drawn because this page hit an error after '
        + 'loading' + (trouble ? ': ' + trouble : '')
        + '. That is a fault in DiaHub rather than in your connection.';
    }

    return 'The 3D model could not be drawn because Three.js never loaded'
      + (trouble ? ', and the browser reported: ' + trouble : '')
      + '. Open the console with F12 and look at the address it tried to fetch. '
      + 'If that address looks wrong, the fault is in DiaHub; if it looks right, '
      + 'it is the connection to the CDN.';
  }

  function check() {
    if (window.__diahubConfiguratorReady) {
      stage.classList.remove('is-broken');
      return;
    }

    var waited = Date.now() - started;

    // A module that threw has already failed, so show the error at once.
    var failedOutright = window.__diahubModuleStarted && trouble !== null;

    if ((failedOutright || waited >= WARN_AFTER) && !stage.classList.contains('is-broken')) {
      notice.textContent = explain();
      stage.classList.add('is-broken');
    }

    if (waited < GIVE_UP_AFTER) {
      setTimeout(check, 500);
    }
  }

  check();
})();
</script>
@endpush
