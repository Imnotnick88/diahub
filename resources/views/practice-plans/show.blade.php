@extends('layouts.app')

@section('title', $plan->title.' — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Personal Practice Plan')

@push('styles')
@include('practice-plans._styles')
<style>
  .plan-layout{ display:grid; grid-template-columns:minmax(0,8fr) minmax(0,4fr); gap:20px; align-items:start; }
  .plan-big{ font-family:var(--font-display); font-size:38px; font-weight:600; line-height:1.1; }
  .plan-facts{ display:flex; flex-direction:column; gap:14px; margin-top:20px; }
  .plan-facts .k{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.08em; text-transform:uppercase; color:var(--white-faint); }
  .plan-facts .v{ font-size:13.5px; margin-top:4px; line-height:1.5; }
  @media(max-width:1000px){ .plan-layout{ grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">
      <a href="{{ route('tutorials.plans.index') }}" style="text-decoration:underline; text-underline-offset:3px;">Personal Practice Plan</a>
    </div>
    <h1 class="display-2 mt-12">{{ $plan->title }}</h1>
    <div class="plan-meta mt-16">
      <span class="badge">{{ $plan->level_label }}</span>
      <span class="badge">{{ $plan->time_label }}</span>
      @if ($plan->isFinished())
        <span class="badge badge-live badge-dot">Finished</span>
      @else
        <span class="badge badge-live badge-dot">Week {{ $plan->currentWeek() }} of 4</span>
      @endif
    </div>
  </div>
  <div class="flex gap-10" style="flex-wrap:wrap;">
    <a href="{{ route('tutorials.plans.index') }}" class="btn btn-ghost">Build another plan</a>
    <form method="POST" action="{{ route('tutorials.plans.destroy', $plan) }}"
          onsubmit="return confirm('Delete this plan and its progress? This cannot be undone.');">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ghost">Delete</button>
    </form>
  </div>
</div>

<div class="plan-layout">

  <div class="card">
    <p style="font-size:13.5px; line-height:1.75;">{{ $plan->summary }}</p>
    <div class="mt-32">
      @include('practice-plans._weeks', ['weeks' => $plan->weeks, 'tutorials' => $tutorials, 'plan' => $plan])
    </div>
  </div>

  <div class="card" style="position:sticky; top:20px;">
    <div class="eyebrow mb-16">Progress</div>
    <div class="plan-big" data-plan-percent>{{ $plan->progressPercent() }}%</div>
    <div class="plan-bar mt-12"><span data-plan-bar style="width:{{ $plan->progressPercent() }}%;"></span></div>
    <p class="text-dim mt-12" style="font-size:12.5px;">
      <span data-plan-count>{{ $plan->doneCount() }} of {{ $plan->totalSessions() }}</span> sessions done.
      <span data-plan-finished @unless ($plan->isFinished()) hidden @endunless>Well done, that is the whole plan.</span>
    </p>

    <div class="plan-facts">
      <div>
        <div class="k">Goal</div>
        <div class="v">{{ $plan->goal }}</div>
      </div>
      <div>
        <div class="k">Started</div>
        <div class="v">{{ $plan->created_at?->format('j F Y') }}</div>
      </div>
      <div>
        <div class="k">Built by</div>
        <div class="v">{{ $plan->cameFromAi() ? 'Gemini ('.$plan->model.')' : 'DiaHub\'s own planning rules' }}, using only tutorials from the library</div>
      </div>
    </div>
  </div>

</div>

@endsection

@push('scripts')
<script>
// Tick sessions off without reloading the page. Without JavaScript the forms still work.
(function () {
  var percent = document.querySelector('[data-plan-percent]');
  var bar = document.querySelector('[data-plan-bar]');
  var count = document.querySelector('[data-plan-count]');
  var finished = document.querySelector('[data-plan-finished]');

  document.querySelectorAll('[data-tick-form]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var button = form.querySelector('button');
      var row = form.closest('.plan-session');
      button.disabled = true;

      fetch(form.action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
        body: new FormData(form)
      })
        .then(function (response) {
          if (!response.ok) { throw new Error('status ' + response.status); }
          return response.json();
        })
        .then(function (data) {
          button.classList.toggle('is-done', data.done);
          button.setAttribute('aria-pressed', data.done ? 'true' : 'false');
          row.classList.toggle('is-done', data.done);
          percent.textContent = data.percent + '%';
          bar.style.width = data.percent + '%';
          count.textContent = data.done_count + ' of ' + data.total;
          finished.hidden = !data.finished;
        })
        .catch(function () { form.submit(); })
        .then(function () { button.disabled = false; });
    });
  });
})();
</script>
@endpush
