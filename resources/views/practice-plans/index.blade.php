@extends('layouts.app')

@section('title', 'Personal Practice Plan — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Personal Practice Plan')

@push('styles')
@include('practice-plans._styles')
<style>
  .plan-layout{ display:grid; grid-template-columns:minmax(0,5fr) minmax(0,7fr); gap:20px; align-items:start; }
  .plan-saved-row{ display:flex; align-items:center; gap:16px; padding:14px 0; border-bottom:1px solid var(--line); color:inherit; }
  .plan-saved-row:last-child{ border-bottom:none; }
  .plan-saved-row:hover .n{ text-decoration:underline; text-underline-offset:3px; }
  .plan-saved-row .n{ font-size:14px; font-weight:500; }
  .plan-saved-row .s{ font-family:var(--font-mono); font-size:11px; color:var(--white-faint); margin-top:4px; }
  .plan-step{ display:flex; gap:12px; padding:10px 0; font-size:13px; color:var(--white-dim); line-height:1.6; }
  .plan-hours{ display:flex; align-items:center; gap:10px; }
  .plan-hours input{ max-width:140px; }
  .plan-hours span{ font-size:13px; color:var(--white-dim); }
  .plan-step b{ font-family:var(--font-mono); font-weight:500; color:var(--white-faint); width:18px; flex-shrink:0; }
  @media(max-width:1000px){ .plan-layout{ grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">
      <a href="{{ route('tutorials.index') }}" style="text-decoration:underline; text-underline-offset:3px;">Tutorial Hub</a>
    </div>
    <h1 class="display-2 mt-12">Personal Practice Plan</h1>
    <p class="text-dim mt-8" style="max-width:600px;">
      Tell DiaHub your level, your goal and how much time you have each week.
      The AI builds a four-week plan that links only to tutorials already in
      the DiaHub library, so every video in it can be watched here.
    </p>
  </div>
  <a href="{{ route('tutorials.index') }}" class="btn btn-ghost">Back to tutorials</a>
</div>

@include('partials._error-summary')

<div class="plan-layout">

  {{-- The request --}}
  <div class="card">
    <div class="eyebrow mb-16">Your request</div>

    @if ($tutorialCount === 0)
      <p class="text-dim" style="font-size:13px; line-height:1.7;">
        The library has no tutorials yet, so a plan cannot be built. Plans
        become available once tutorials have been added to the Tutorial Hub.
      </p>
    @else
      <form method="POST" action="{{ route('tutorials.plans.generate') }}" id="plan-form">
        @csrf

        <x-field name="level" label="Your level">
          <select id="level" name="level" required>
            @foreach ($levels as $level)
              <option value="{{ $level }}" @selected(old('level', $draft['level'] ?? 'beginner') === $level)>{{ ucfirst($level) }}</option>
            @endforeach
          </select>
        </x-field>

        <x-field name="goal" label="Goal" hint="— what you want to be able to do">
          <input type="text" id="goal" name="goal" required minlength="3" maxlength="{{ \App\Services\PracticePlanner::GOAL_LIMIT }}"
                 placeholder="learn 2 diabolos" autocomplete="off"
                 value="{{ old('goal', $draft['goal'] ?? '') }}">
          <div class="plan-chips">
            @foreach (['learn 2 diabolos', 'a clean vertax', 'the sun trick', 'my first stick release'] as $idea)
              <button type="button" class="plan-chip" data-goal="{{ $idea }}">{{ $idea }}</button>
            @endforeach
          </div>
        </x-field>

        @php($hoursNow = isset($draft['minutes_per_week']) ? rtrim(rtrim(number_format($draft['minutes_per_week'] / 60, 2, '.', ''), '0'), '.') : 2)
        <x-field name="hours_per_week" label="Practice time per week" hint="— in hours, up to {{ \App\Services\PracticePlanner::MAX_HOURS }}">
          <div class="plan-hours">
            <input type="number" id="hours_per_week" name="hours_per_week" required
                   min="{{ \App\Services\PracticePlanner::MIN_HOURS }}" max="{{ \App\Services\PracticePlanner::MAX_HOURS }}" step="0.5"
                   inputmode="decimal" placeholder="3"
                   value="{{ old('hours_per_week', $hoursNow) }}">
            <span>hours a week</span>
          </div>
          <p class="text-faint mt-8" style="font-size:11.5px; line-height:1.6;">
            For example 3, or 1.5 for an hour and a half. The most is
            {{ \App\Services\PracticePlanner::MAX_HOURS }} hours, which is 12 hours a day, every day.
          </p>
        </x-field>

        <button type="submit" class="btn btn-primary btn-block mt-8" id="plan-go">
          <span data-label>{{ $draft ? 'Build a new plan' : 'Build my plan' }}</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <p class="text-faint mt-8" style="font-size:11.5px; line-height:1.6;" id="plan-wait" hidden>
          Building your plan. This can take up to half a minute while every
          session is matched to a tutorial in the library…
        </p>
      </form>
    @endif
  </div>

  {{-- The plan just built, or how it works --}}
  <div class="card" id="draft">
    @if ($draft)
      <div class="flex justify-between items-center gap-10" style="flex-wrap:wrap;">
        <div class="eyebrow" style="margin:0;">Your plan &middot; not saved yet</div>
        <span class="plan-source">
          {{ $draft['source'] === 'gemini' ? 'Built by Gemini ('.$draft['model'].')' : 'Built by DiaHub\'s own rules' }}
          &middot; every tutorial checked against the library
        </span>
      </div>

      <h2 class="display-3 mt-16">{{ $draft['title'] }}</h2>
      <div class="plan-meta mt-12">
        <span class="badge">{{ ucfirst($draft['level']) }}</span>
        <span class="badge">{{ \App\Models\PracticePlan::minutesLabel($draft['minutes_per_week']) }} a week</span>
        <span class="badge">4 weeks</span>
      </div>

      @if ($draft['note'])
        <p class="text-dim mt-16" style="font-size:12.5px; line-height:1.6;">{{ $draft['note'] }}</p>
      @endif
      @if ($draft['rejected'] > 0)
        <p class="text-faint mt-8" style="font-size:11.5px; line-height:1.6;">
          {{ $draft['rejected'] }} AI {{ Str::plural('suggestion', $draft['rejected']) }} pointed at
          {{ $draft['rejected'] === 1 ? 'a video' : 'videos' }} not in the library and {{ $draft['rejected'] === 1 ? 'was' : 'were' }} left out.
        </p>
      @endif

      <p class="mt-16" style="font-size:13.5px; line-height:1.75;">{{ $draft['summary'] }}</p>

      <div class="mt-24">
        @include('practice-plans._weeks', ['weeks' => $draft['weeks'], 'tutorials' => $draftTutorials, 'plan' => null])
      </div>

      <form method="POST" action="{{ route('tutorials.plans.store') }}" class="mt-24">
        @csrf
        <x-field name="title" label="Name this plan" hint="(optional)">
          <input type="text" id="title" name="title" maxlength="120" value="{{ old('title', $draft['title']) }}">
        </x-field>
        <div class="flex gap-10" style="flex-wrap:wrap;">
          <button type="submit" class="btn btn-primary">
            Save this plan
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
          <button type="submit" form="plan-discard" class="btn btn-ghost">Discard</button>
        </div>
      </form>
      <form method="POST" action="{{ route('tutorials.plans.discard') }}" id="plan-discard">
        @csrf
        @method('DELETE')
      </form>
    @else
      <div class="eyebrow mb-16">How it works</div>
      <div class="plan-step"><b>01</b><span>Choose your level, describe your goal, and pick how much time you can practise each week.</span></div>
      <div class="plan-step"><b>02</b><span>Gemini is given the list of tutorials in the DiaHub library and builds four weeks of sessions from it, starting at your level and working towards your goal.</span></div>
      <div class="plan-step"><b>03</b><span>Every session is checked against the library before it is shown, so the plan can never link to a video that is not here.</span></div>
      <div class="plan-step"><b>04</b><span>Save the plan to tick sessions off as you go. Your progress and this week's sessions appear on the dashboard.</span></div>
    @endif
  </div>

</div>

{{-- Saved plans --}}
<div class="card mt-24">
  <div class="flex justify-between items-center mb-16">
    <h3 class="display-3">My saved plans</h3>
    <span class="badge">{{ $plans->count() }}</span>
  </div>

  @if ($plans->isEmpty())
    <p class="text-dim" style="font-size:13px; line-height:1.7;">
      No plans saved yet. Build one above and choose "Save this plan" to keep it.
    </p>
  @else
    @foreach ($plans as $plan)
      <a class="plan-saved-row" href="{{ route('tutorials.plans.show', $plan) }}">
        <div style="flex:1; min-width:0;">
          <div class="n">{{ $plan->title }}</div>
          <div class="s">
            {{ $plan->level_label }} &middot; {{ $plan->time_label }} &middot; saved {{ $plan->created_at?->format('d M Y') }}
            &middot; {{ $plan->isFinished() ? 'finished' : 'week '.$plan->currentWeek().' of 4' }}
          </div>
        </div>
        <div style="width:140px; flex-shrink:0;">
          <div class="plan-bar"><span style="width:{{ $plan->progressPercent() }}%;"></span></div>
          <div class="text-faint mono mt-8" style="font-size:10.5px; text-align:right;">{{ $plan->doneCount() }} / {{ $plan->totalSessions() }} done</div>
        </div>
      </a>
    @endforeach
  @endif
</div>

@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('plan-form');
  if (!form) { return; }

  var goal = document.getElementById('goal');
  document.querySelectorAll('[data-goal]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      goal.value = chip.getAttribute('data-goal');
      goal.focus();
    });
  });

  // Gemini can take a while, so the button says so and cannot be pressed twice.
  form.addEventListener('submit', function () {
    var button = document.getElementById('plan-go');
    button.disabled = true;
    button.querySelector('[data-label]').textContent = 'Building your plan…';
    document.getElementById('plan-wait').hidden = false;
  });
})();
</script>
@endpush
