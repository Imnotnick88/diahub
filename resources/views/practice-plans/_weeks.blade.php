{{--
  The four weeks of a plan.
  $weeks      the plan's weeks
  $tutorials  library tutorials by id (a removed tutorial is simply missing)
  $plan       the saved plan, when sessions can be ticked off; null for an unsaved plan
--}}
@php($plan = $plan ?? null)
@php($nowWeek = $plan?->currentWeek())

@foreach ($weeks as $week)
  <div class="plan-week {{ $nowWeek === $week['week'] && ! $plan->isFinished() ? 'is-now' : '' }}">
    <div class="plan-week-head">
      <h4>Week {{ $week['week'] }} &middot; {{ $week['focus'] }}</h4>
      <span class="k">
        @if ($nowWeek === $week['week'] && ! $plan->isFinished())
          This week &middot;
        @endif
        {{ \App\Models\PracticePlan::minutesLabel(array_sum(array_column($week['sessions'], 'minutes'))) }}
        &middot; {{ count($week['sessions']) }} {{ Str::plural('session', count($week['sessions'])) }}
      </span>
    </div>

    @foreach ($week['sessions'] as $session)
      @php($tutorial = $tutorials[$session['tutorial_id']] ?? null)
      @php($done = $plan?->isDone($session['key']) ?? false)

      <div class="plan-session {{ $done ? 'is-done' : '' }}" id="{{ $session['key'] }}">
        @if ($plan)
          <form method="POST" action="{{ route('tutorials.plans.progress', $plan) }}" data-tick-form>
            @csrf
            @method('PATCH')
            <input type="hidden" name="session" value="{{ $session['key'] }}">
            <button type="submit" class="plan-tick {{ $done ? 'is-done' : '' }}"
                    aria-pressed="{{ $done ? 'true' : 'false' }}"
                    aria-label="{{ $done ? 'Mark as not done' : 'Mark as done' }}: {{ $session['title'] }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            </button>
          </form>
        @endif

        <div class="plan-thumb">
          @if ($tutorial?->thumbnail_url)
            <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy">
          @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10 9l6 3-6 3z"/></svg>
          @endif
        </div>

        <div style="flex:1; min-width:0;">
          @if ($tutorial)
            <a class="t" href="{{ route('tutorials.show', $tutorial) }}">{{ $tutorial->title }}</a>
          @else
            <span class="t">{{ $session['title'] }}</span>
          @endif
          <div class="task">{{ $session['task'] }}</div>
          <div class="m">
            {{ $session['minutes'] }} min
            @if ($tutorial)
              &middot; {{ $tutorial->skill_level_label }}@if ($tutorial->duration) &middot; video {{ $tutorial->duration }}@endif
            @else
              &middot; this tutorial has since been removed from the library
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endforeach
