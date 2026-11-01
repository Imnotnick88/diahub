@extends('layouts.app')

@section('title', $profile->display_name.' — Tutor Scheduling — DiaHub')
@section('topbar-eyebrow', 'TUTOR SCHEDULING')
@section('topbar-title', $profile->display_name)

@push('styles')
<style>
  .tutor-head{ display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap; }
  .tutor-head .who{ flex:1; min-width:240px; }

  .week{
    display:grid; grid-template-columns:repeat(7, 1fr); gap:1px;
    background:var(--line); border:1px solid var(--line);
    border-radius:var(--radius-m); overflow:hidden;
  }
  .day{ background:var(--black); display:flex; flex-direction:column; }
  .day-head{ background:var(--black-soft); padding:12px 8px; text-align:center; }
  .day-head .dow{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); }
  .day-head .num{ font-size:15px; font-weight:600; margin-top:4px; }
  .day.is-today .day-head{ background:var(--black-elev); }
  .day.is-today .day-head .num{ font-weight:700; }

  .day-slots{ padding:10px 8px; display:flex; flex-direction:column; gap:8px; min-height:74px; }

  .slot{ display:block; cursor:pointer; }
  .slot input{ position:absolute; width:1px; height:1px; opacity:0; }
  .slot .chip{
    display:block; font-family:var(--font-mono); font-size:11px; text-align:center;
    padding:8px 2px; border:1px solid var(--line-strong); border-radius:6px;
    color:var(--white-dim); line-height:1.35;
  }
  .slot .chip .how{ display:block; font-size:9px; opacity:.6; margin-top:2px; }
  .slot:hover .chip{ border-color:var(--white-faint); color:var(--white); }
  .slot input:checked + .chip{
    background:var(--white); color:var(--black); border-color:var(--white); font-weight:600;
  }
  .slot input:checked + .chip .how{ opacity:.75; }
  .slot input:focus-visible + .chip{ outline:2px solid var(--success); outline-offset:2px; }

  .chip.is-taken{
    border-style:dashed; color:var(--white-faint); cursor:not-allowed;
    text-decoration:line-through; text-decoration-thickness:1px;
  }

  .booking-bar{
    display:flex; justify-content:space-between; align-items:flex-end;
    gap:20px; flex-wrap:wrap; margin-top:24px;
  }
  .booking-bar .chosen{ font-size:11.5px; }
  .booking-bar .chosen .what{ font-family:var(--font-mono); color:var(--white); }

  .how-row{ display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
  .how-row label{ display:inline-flex; align-items:center; gap:6px; font-size:12px; cursor:pointer; }
  .how-row label.is-off{ opacity:.35; cursor:not-allowed; }

  .review{ padding:16px 0; border-top:1px solid var(--line); }
  .review:first-child{ border-top:0; padding-top:0; }
  .review .top{ display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
  .review .by{ font-size:12.5px; font-weight:500; }
  .review .on{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); }
  .review p{ font-size:13px; line-height:1.65; margin-top:8px; color:var(--white-dim); }
  .review form{ margin:0; }
  .rating-big{ display:flex; align-items:center; gap:10px; }
  .rating-big .num{ font-size:26px; font-weight:600; line-height:1; }
  .rating-big .stars{ font-size:16px; }

  /* Week or month, chosen above the calendar. */
  .view-switch{ display:inline-flex; border:1px solid var(--line-strong); border-radius:999px; padding:3px; }
  .view-switch a{
    font-size:12px; padding:6px 14px; border-radius:999px; color:var(--white-dim); text-decoration:none;
  }
  .view-switch a.is-on{ background:var(--white); color:var(--black); font-weight:600; }
  .day.is-picked{ box-shadow:inset 0 0 0 2px var(--white); }

  /* The month view: a count of open times per day. */
  .month{
    display:grid; grid-template-columns:repeat(7, 1fr); gap:1px;
    background:var(--line); border:1px solid var(--line);
    border-radius:var(--radius-m); overflow:hidden;
  }
  .month .dow{
    background:var(--black-soft); padding:10px 4px; text-align:center;
    font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint);
  }
  .mday{
    background:var(--black); min-height:86px; padding:8px; display:flex; flex-direction:column; gap:6px;
    color:inherit; text-decoration:none;
  }
  a.mday:hover{ background:var(--black-soft); }
  .mday .n{ font-size:13.5px; font-weight:600; }
  .mday.is-other .n{ color:var(--white-faint); font-weight:400; }
  .mday.is-today{ background:var(--black-elev); }
  .mday.is-today .n{ text-decoration:underline; text-underline-offset:3px; }
  .mday.is-off{ opacity:.45; }
  .mday .open{
    align-self:flex-start; font-family:var(--font-mono); font-size:10.5px;
    padding:3px 7px; border-radius:999px; background:var(--white); color:var(--black);
  }
  .mday .booked{ font-family:var(--font-mono); font-size:10px; color:var(--white-faint); }

  @media(max-width:760px){
    .week{ grid-template-columns:repeat(2, 1fr); }
    .day-slots{ min-height:0; }
    .mday{ min-height:58px; padding:6px 4px; align-items:center; }
    .mday .open{ font-size:0; width:8px; height:8px; padding:0; align-self:center; }
    .mday .booked{ display:none; }
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Tutor</div>
    <h1 class="display-2 mt-12">{{ $profile->display_name }}</h1>
  </div>
  <a href="{{ route('tutors.index') }}" class="btn btn-ghost btn-sm">All tutors</a>
</div>

<div class="card mb-24">
  <div class="tutor-head">
    @include('tutors._avatar', ['profile' => $profile, 'size' => 'avatar-lg'])

    <div class="who">
      <div class="text-faint mono" style="font-size:11.5px;">{{ $profile->summary_line }}</div>

      <a href="#ratings" class="rating-line" style="margin-top:8px; text-decoration:none;">
        @if ($profile->reviews_count > 0)
          @include('tutors._stars', ['rating' => $profile->reviews_avg_rating])
          {{ number_format((float) $profile->reviews_avg_rating, 1) }} from {{ $profile->reviews_count }} {{ Str::plural('rating', $profile->reviews_count) }}
        @else
          No ratings yet
        @endif
      </a>

      <div class="flex gap-6 mt-8" style="flex-wrap:wrap;">
        @foreach ($profile->modes() as $offered)
          <span class="badge">{{ \App\Models\TutorProfile::labelForMode($offered) }}</span>
        @endforeach
        <span class="badge">Teaches {{ strtolower($profile->skill_level_label) }}</span>
      </div>

      @if ($profile->headline)
        <p class="mt-16" style="font-size:13.5px; font-weight:500;">{{ $profile->headline }}</p>
      @endif

      <p class="text-dim mt-8" style="font-size:13px; line-height:1.7; white-space:pre-line;">{{ $profile->bio }}</p>
    </div>

    <div style="text-align:right;">
      @if ($profile->rate_label)
        <div class="mono" style="font-size:17px;">{{ $profile->rate_label }}<span class="text-faint" style="font-size:12px;">/hr</span></div>
      @else
        <div class="text-faint" style="font-size:12px;">Rate on request</div>
      @endif
      <div class="text-faint" style="font-size:10.5px; margin-top:6px; max-width:150px;">
        Paid directly to the tutor. DiaHub takes no payment.
      </div>
    </div>
  </div>
</div>

<div class="card" id="booking">
  <div class="flex justify-between items-center mb-24" style="flex-wrap:wrap; gap:14px;">
    <div>
      <div class="eyebrow">Booking</div>
      <h2 class="display-3 mt-12" style="font-size:19px;">
        {{ $profile->display_name }} &mdash;
        @if ($view === 'month')
          {{ $month->format('F Y') }}
        @else
          {{ $monday->isSameWeek(now()) ? 'this week' : $monday->format('\w\e\e\k \o\f j M') }}
        @endif
      </h2>
    </div>

    <div class="flex gap-10 items-center" style="flex-wrap:wrap;">
      {{-- Week or a whole month at a glance. --}}
      <nav class="view-switch" aria-label="Calendar view">
        @php($weekTarget = $view === 'month' && ! $month->isSameMonth(now()) ? $month->copy()->startOfWeek() : $monday)
        <a href="{{ route('tutors.show', ['profile' => $profile, 'week' => $weekTarget->toDateString()]) }}#booking"
           class="{{ $view === 'week' ? 'is-on' : '' }}" @if ($view === 'week') aria-current="page" @endif>Week</a>
        <a href="{{ route('tutors.show', ['profile' => $profile, 'view' => 'month', 'month' => $monday->format('Y-m')]) }}#booking"
           class="{{ $view === 'month' ? 'is-on' : '' }}" @if ($view === 'month') aria-current="page" @endif>Month</a>
      </nav>

      {{-- Worked out in one line each, as a block would clash with the one-line ones. --}}
      @php($isMonth = $view === 'month')
      @php($back = $isMonth ? ($previousMonth ? route('tutors.show', ['profile' => $profile, 'view' => 'month', 'month' => $previousMonth]).'#booking' : null) : ($previousWeek ? route('tutors.show', ['profile' => $profile, 'week' => $previousWeek]).'#booking' : null))
      @php($forward = $isMonth ? ($nextMonth ? route('tutors.show', ['profile' => $profile, 'view' => 'month', 'month' => $nextMonth]).'#booking' : null) : ($nextWeek ? route('tutors.show', ['profile' => $profile, 'week' => $nextWeek]).'#booking' : null))
      @php($span = $isMonth ? $month->format('F Y') : $monday->format('j').' – '.$monday->copy()->addDays(6)->format('j M Y'))
      @php($unit = $isMonth ? 'month' : 'week')

      @if ($back)
        <a href="{{ $back }}" class="btn btn-ghost btn-sm" aria-label="Previous {{ $unit }}">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
      @else
        <span class="btn btn-ghost btn-sm is-inert" aria-hidden="true">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </span>
      @endif

      <span class="mono text-dim" style="font-size:12.5px;">{{ $span }}</span>

      @if ($forward)
        <a href="{{ $forward }}" class="btn btn-ghost btn-sm" aria-label="Next {{ $unit }}">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
        </a>
      @else
        <span class="btn btn-ghost btn-sm is-inert" aria-hidden="true">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
        </span>
      @endif
    </div>
  </div>

  @if ($view === 'month')

    {{-- The whole month: each day shows how many times are open. --}}
    <div class="month">
      @foreach (['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'] as $dow)
        <div class="dow">{{ $dow }}</div>
      @endforeach

      @foreach ($monthDays as $cell)
        @php($classes = trim(($cell['inMonth'] ? '' : 'is-other').' '.($cell['date']->isToday() ? 'is-today' : '').' '.($cell['reachable'] ? '' : 'is-off')))
        @php($label = $cell['date']->format('l j F').': '.($cell['open'] > 0 ? $cell['open'].' open '.Str::plural('time', $cell['open']) : 'no open times'))

        @if ($cell['reachable'])
          <a href="{{ route('tutors.show', ['profile' => $profile, 'week' => $cell['date']->toDateString(), 'day' => $cell['date']->toDateString()]) }}#booking"
             class="mday {{ $classes }}" aria-label="{{ $label }}">
        @else
          <div class="mday {{ $classes }}" aria-label="{{ $label }}">
        @endif
            <span class="n">{{ $cell['date']->format('j') }}</span>
            @if ($cell['open'] > 0)
              <span class="open">{{ $cell['open'] }} open</span>
            @endif
            @if ($cell['booked'] > 0)
              <span class="booked">{{ $cell['booked'] }} booked</span>
            @endif
        @if ($cell['reachable'])
          </a>
        @else
          </div>
        @endif
      @endforeach
    </div>

    <p class="text-faint mt-16" style="font-size:12px;">
      @if ($openCount === 0)
        {{ $profile->display_name }} has no open slots at the moment. New slots appear here as they are added.
      @else
        Click a day to see its times and book.
      @endif
    </p>

  @else

  @php($viewer = auth()->user())
  @php($isOwnListing = $profile->isOwnedBy($viewer))

  <form method="POST" action="{{ route('bookings.store') }}" id="booking-form">
    @csrf

    <div class="week">
      @foreach ($days as $day)
        <div class="day {{ $day['date']->isToday() ? 'is-today' : '' }} {{ $pickedDay && $day['date']->isSameDay($pickedDay) ? 'is-picked' : '' }}">
          <div class="day-head">
            <div class="dow">{{ strtoupper($day['date']->format('D')) }}</div>
            <div class="num">{{ $day['date']->format('j') }}</div>
          </div>

          <div class="day-slots">
            @foreach ($day['slots'] as $slot)
              @php($taken = $slot->heldBy->isNotEmpty())
              @php($gone = $slot->hasPassed())

              @if ($taken || $gone || $isOwnListing || ! auth()->check())
                <span class="chip {{ $taken || $gone ? 'is-taken' : '' }}"
                      title="{{ $taken ? 'Already booked' : ($gone ? 'This time has passed' : ($isOwnListing ? 'Your own slot' : 'Sign in to book this slot')) }}">
                  {{ $slot->chip_label }}
                  <span class="how">{{ $taken ? 'booked' : ($gone ? 'passed' : $slot->mode_label) }}</span>
                </span>
              @else
                <label class="slot">
                  <input type="radio" name="availability_id" value="{{ $slot->id }}"
                         data-when="{{ $slot->when_label }}"
                         data-length="{{ $slot->length_label }}"
                         data-modes="{{ implode(',', $slot->bookableModes()) }}"
                         data-note="{{ $slot->note }}"
                         @checked(old('availability_id') == $slot->id)
                         required>
                  <span class="chip">
                    {{ $slot->chip_label }}
                    <span class="how">{{ $slot->mode_label }}</span>
                  </span>
                </label>
              @endif
            @endforeach
          </div>
        </div>
      @endforeach
    </div>

    @if ($openCount === 0)
      <p class="text-faint mt-16" style="font-size:12px;">
        {{ $profile->display_name }} has no open slots at the moment. The arrows
        above move through the weeks, or switch to Month to see several weeks at once.
      </p>
    @endif

    @auth
      @if ($isOwnListing)

        <p class="text-dim mt-24" style="font-size:12.5px;">
          This is your own listing, which is why nothing here can be selected.
          Slots are opened and withdrawn on
          <a href="{{ route('tutors.edit') }}">your listing page</a>.
        </p>

      @else

        <div class="booking-bar">
          <div style="flex:1; min-width:260px;">
            <p class="text-faint chosen">
              Selected: <span class="what" id="chosen-slot">nothing yet &mdash; pick a time above</span>
            </p>

            <div class="how-row" id="mode-row">
              @foreach (\App\Models\TutorProfile::MODES as $option)
                <label data-mode="{{ $option }}">
                  <input type="radio" name="mode" value="{{ $option }}" required
                         @checked(old('mode') === $option)>
                  <span>{{ \App\Models\TutorProfile::labelForMode($option) }}</span>
                </label>
              @endforeach
            </div>

            <div class="field mt-16" style="max-width:420px;">
              <label for="message">
                Anything the tutor should know <span class="text-faint">(optional)</span>
              </label>
              <textarea id="message" name="message" rows="2" maxlength="500"
                        placeholder="What you want to work on, how long you have been playing.">{{ old('message') }}</textarea>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-sm">
            Confirm booking
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
        </div>

        <p class="text-faint mt-16" style="font-size:11px;">
          The request goes to {{ $profile->display_name }} for approval. You will
          be told the answer on your bookings page.
        </p>

      @endif
    @else
      <p class="text-dim mt-24" style="font-size:12.5px;">
        <a href="{{ route('login') }}">Sign in</a> to request one of these slots.
      </p>
    @endauth
  </form>

  @endif
</div>

{{-- Ratings left by students after their lessons. --}}
<div class="card mt-24" id="ratings">
  <div class="flex justify-between items-center mb-24" style="flex-wrap:wrap; gap:14px;">
    <div>
      <div class="eyebrow">Ratings</div>
      <h2 class="display-3 mt-12" style="font-size:19px;">What students say</h2>
    </div>

    @if ($profile->reviews_count > 0)
      <div class="rating-big">
        <span class="num">{{ number_format((float) $profile->reviews_avg_rating, 1) }}</span>
        <div>
          @include('tutors._stars', ['rating' => $profile->reviews_avg_rating])
          <div class="text-faint mono" style="font-size:10.5px; margin-top:4px;">
            {{ $profile->reviews_count }} {{ Str::plural('rating', $profile->reviews_count) }}
          </div>
        </div>
      </div>
    @endif
  </div>

  @forelse ($reviews as $review)
    <div class="review">
      <div class="top">
        <div class="flex items-center gap-10" style="flex-wrap:wrap;">
          @include('tutors._stars', ['rating' => $review->rating])
          <span class="by">{{ $review->authorNameFor(auth()->user()) }}</span>
          <span class="on">{{ $review->created_at?->format('j M Y') }}</span>
        </div>

        @if ($review->isRemovableBy(auth()->user()))
          <form method="POST" action="{{ route('reviews.destroy', $review) }}"
                onsubmit="return confirm('Remove this rating?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-text btn-sm">Remove</button>
          </form>
        @endif
      </div>

      @if ($review->comment)
        <p>{{ $review->comment }}</p>
      @endif
    </div>
  @empty
    <p class="text-faint" style="font-size:12.5px;">
      No ratings yet. Students are able to rate {{ $profile->display_name }} from
      their bookings page once a confirmed lesson has finished.
    </p>
  @endforelse
</div>

@endsection

@push('scripts')
<script>
// Keep the selected slot and online/in-person choice in sync.
(function () {
  var form = document.getElementById('booking-form');
  if (!form) { return; }

  var chosen = document.getElementById('chosen-slot');
  var modeRow = document.getElementById('mode-row');
  if (!chosen || !modeRow) { return; }

  var modeLabels = Array.prototype.slice.call(modeRow.querySelectorAll('label'));

  function describe(radio) {
    var parts = [radio.getAttribute('data-when'), radio.getAttribute('data-length')];
    var note = radio.getAttribute('data-note');
    if (note) { parts.push(note); }
    return parts.join(' · ');
  }

  function applyModes(radio) {
    var allowed = (radio.getAttribute('data-modes') || '').split(',');
    var live = [];

    modeLabels.forEach(function (label) {
      var input = label.querySelector('input');
      var ok = allowed.indexOf(label.getAttribute('data-mode')) !== -1;

      input.disabled = !ok;
      label.classList.toggle('is-off', !ok);

      if (!ok) { input.checked = false; } else { live.push(input); }
    });

    // One way of teaching leaves nothing to decide, so decide it.
    if (live.length === 1) { live[0].checked = true; }
  }

  function refresh() {
    var radio = form.querySelector('input[name="availability_id"]:checked');
    if (!radio) { return; }

    chosen.textContent = describe(radio);
    applyModes(radio);
  }

  form.addEventListener('change', function (event) {
    if (event.target && event.target.name === 'availability_id') { refresh(); }
  });

  refresh();
})();
</script>
@endpush
