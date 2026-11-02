@extends('layouts.app')

@section('title', 'My bookings — DiaHub')
@section('topbar-eyebrow', 'TUTOR SCHEDULING')
@section('topbar-title', 'Bookings')

@push('styles')
<style>
  .booking{
    display:flex; gap:18px; align-items:flex-start; padding:16px 18px;
    border:1px solid var(--line); border-radius:var(--radius-m);
  }
  .booking + .booking{ margin-top:10px; }
  .booking.is-waiting{ border-color:var(--line-strong); }
  .booking.is-off{ opacity:.6; }

  .booking .body{ flex:1; min-width:0; }
  .booking .at{ font-family:var(--font-mono); font-size:13px; }
  .booking .who{ font-size:12.5px; margin-top:4px; }
  .booking .sub{ font-size:11px; color:var(--white-faint); margin-top:4px; }
  .booking .said{
    font-size:12px; line-height:1.6; margin-top:10px; padding:10px 12px;
    border-left:2px solid var(--line-strong); color:var(--white-dim);
  }
  .booking .side{ display:flex; flex-direction:column; align-items:flex-end; gap:8px; }
  .booking form{ margin:0; }

  .answer{ margin-top:12px; display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start; }
  .answer input[type="text"]{
    flex:1; min-width:200px; padding:8px 12px; font-size:12px;
    border:1px solid var(--line); border-radius:var(--radius-s);
    background:var(--black-soft); color:var(--white);
  }

  .next-up{ display:flex; gap:12px; flex-wrap:wrap; margin-bottom:28px; }
  .next-up .pill{
    padding:12px 16px; border:1px solid var(--line-strong);
    border-radius:var(--radius-m); background:var(--black-card);
  }
  .next-up .pill .when{ font-family:var(--font-mono); font-size:12.5px; }
  .next-up .pill .with{ font-size:11px; color:var(--white-faint); margin-top:3px; }

  .rate{ margin-top:14px; border-top:1px solid var(--line); padding-top:12px; }
  .rate summary{ cursor:pointer; font-size:12.5px; font-weight:500; list-style:none; display:flex; align-items:center; gap:8px; }
  .rate summary::-webkit-details-marker{ display:none; }
  .rate form{ margin-top:12px; display:flex; flex-direction:column; gap:10px; max-width:460px; }
  .rate textarea{
    width:100%; padding:9px 12px; font-size:12.5px; resize:vertical;
    border:1px solid var(--line); border-radius:var(--radius-s);
    background:var(--black-soft); color:var(--white);
  }
  .rate .anon{ display:inline-flex; align-items:center; gap:8px; font-size:12px; color:var(--white-dim); cursor:pointer; }

  @media(max-width:600px){
    .booking{ flex-direction:column; gap:12px; }
    .booking .side{ flex-direction:row; align-items:center; justify-content:space-between; width:100%; }
    .answer input[type="text"]{ min-width:0; width:100%; }
  }

  .nothing-here{
    border:1px dashed var(--line-strong); border-radius:var(--radius-m);
    padding:36px 26px; text-align:center;
  }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Tutor Scheduling</div>
    <h1 class="display-2 mt-12">Bookings</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      Sessions you have asked for{{ $isTutor ? ', and the requests students have sent you' : '' }}.
    </p>
  </div>
  <a href="{{ route('tutors.index') }}" class="btn btn-primary btn-sm">Find a tutor</a>
</div>

@if ($upcoming->isNotEmpty())
  <div class="eyebrow mb-16">Next up</div>
  <div class="next-up">
    @foreach ($upcoming as $booking)
      <div class="pill">
        <div class="when">{{ $booking->when_label }}</div>
        <div class="with">
          {{ $booking->belongsToTutor(auth()->user())
              ? 'Teaching '.($booking->student?->name ?? 'a student')
              : 'With '.($booking->tutor?->name ?? 'your tutor') }}
          &middot; {{ $booking->mode_label }}
          @if ($booking->party_size > 1) &middot; {{ $booking->party_label }} @endif
        </div>
      </div>
    @endforeach
  </div>
@endif

@if ($isTutor)
  <div class="tabs mb-24">
    <a href="{{ route('bookings.index') }}" class="tab {{ $view === 'mine' ? 'active' : '' }}">
      Lessons I have booked
    </a>
    <a href="{{ route('bookings.index', ['view' => 'requests']) }}" class="tab {{ $view === 'requests' ? 'active' : '' }}">
      Requests sent to me
      @if ($incoming->where('status', 'pending')->count() > 0)
        <span class="badge badge-fill" style="margin-left:7px;">{{ $incoming->where('status', 'pending')->count() }}</span>
      @endif
    </a>
  </div>
@endif

@if ($isTutor && $view === 'requests')

  {{-- What students have asked this tutor for (FR13) --}}

  @forelse ($incoming as $booking)
    <div class="booking {{ $booking->isPending() ? 'is-waiting' : '' }} {{ $booking->isLive() ? '' : 'is-off' }}">
      <div class="body">
        <div class="at">{{ $booking->when_label }}</div>
        <div class="who">{{ $booking->student?->name ?? 'A student' }}</div>
        <div class="sub">
          {{ $booking->mode_label }}
          @if ($booking->availability) &middot; {{ $booking->availability->length_label }} @endif
          @if ($booking->party_size > 1) &middot; for {{ $booking->party_label }} @endif
          &middot; asked {{ $booking->created_at?->diffForHumans() }}
        </div>

        @if ($booking->message)
          <p class="said">{{ $booking->message }}</p>
        @endif

        @if ($booking->isPending())
          <form method="POST" action="{{ route('bookings.approve', $booking) }}" class="answer">
            @csrf
            <input type="text" name="response_note" maxlength="500"
                   placeholder="Anything to add — the meeting link, where to find the hall (optional)">
            <button type="submit" class="btn btn-primary btn-sm">Confirm</button>
          </form>

          <form method="POST" action="{{ route('bookings.reject', $booking) }}" class="answer">
            @csrf
            <input type="text" name="response_note" maxlength="500" required
                   placeholder="Why you cannot take it — required, the student sees this">
            <button type="submit" class="btn btn-ghost btn-sm">Decline</button>
          </form>
        @elseif ($booking->response_note)
          <p class="said">You said: {{ $booking->response_note }}</p>
        @endif
      </div>

      <div class="side">
        <span class="badge">{{ $booking->status_label }}</span>
      </div>
    </div>
  @empty
    <div class="nothing-here">
      <h2 class="display-3" style="font-size:18px;">No requests yet</h2>
      <p class="text-dim mt-8" style="max-width:420px; margin-left:auto; margin-right:auto;">
        Students can only ask for times that are open on your calendar, so
        the first step is to put some there.
      </p>
      <a href="{{ route('tutors.edit') }}" class="btn btn-ghost btn-sm mt-16">Open some slots</a>
    </div>
  @endforelse

@else

  {{-- What this person has asked for (FR12) --}}

  @forelse ($mine as $booking)
    <div class="booking {{ $booking->isPending() ? 'is-waiting' : '' }} {{ $booking->isLive() ? '' : 'is-off' }}">
      <div class="body">
        <div class="at">{{ $booking->when_label }}</div>
        <div class="who">with {{ $booking->tutor?->name ?? 'a tutor' }}</div>
        <div class="sub">
          {{ $booking->mode_label }}
          @if ($booking->availability) &middot; {{ $booking->availability->length_label }} @endif
          @if ($booking->party_size > 1) &middot; for {{ $booking->party_label }} @endif
          @if ($booking->availability?->note) &middot; {{ $booking->availability->note }} @endif
        </div>

        @if ($booking->response_note)
          <p class="said">
            {{ $booking->tutor?->name ?? 'The tutor' }} said: {{ $booking->response_note }}
          </p>
        @elseif ($booking->isPending())
          <p class="sub" style="margin-top:8px;">
            Waiting for the tutor to answer. The answer appears here.
          </p>
        @endif

        {{-- Rate the lesson once it has finished. --}}
        @if ($booking->isReviewableBy(auth()->user()))
          @php($review = $booking->review)
          <details class="rate" @if (! $review || $errors->any()) open @endif>
            <summary>
              @if ($review)
                @include('tutors._stars', ['rating' => $review->rating])
                <span>You rated this lesson. Edit your rating</span>
              @else
                <span>How was the lesson? Rate {{ $booking->tutor?->name ?? 'your tutor' }}</span>
              @endif
            </summary>

            <form method="POST" action="{{ route('bookings.review', $booking) }}">
              @csrf
              <div class="star-pick" role="radiogroup" aria-label="Rating out of 5">
                @for ($i = 5; $i >= 1; $i--)
                  <input type="radio" id="rate-{{ $booking->id }}-{{ $i }}" name="rating" value="{{ $i }}" required
                         @checked((int) old('rating', $review?->rating) === $i)>
                  <label for="rate-{{ $booking->id }}-{{ $i }}" title="{{ $i }} {{ Str::plural('star', $i) }}">★</label>
                @endfor
              </div>

              <textarea name="comment" rows="2" maxlength="500"
                        placeholder="What went well, or what could be better (optional)">{{ old('comment', $review?->comment) }}</textarea>

              <label class="anon">
                <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous', $review?->is_anonymous))>
                Post anonymously (your name is hidden from the tutor and other students)
              </label>

              <div class="flex gap-10 items-center" style="flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-sm">{{ $review ? 'Update rating' : 'Submit rating' }}</button>
              </div>
            </form>

            @if ($review)
              <form method="POST" action="{{ route('reviews.destroy', $review) }}"
                    onsubmit="return confirm('Remove your rating?');" style="margin-top:6px;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-text btn-sm">Remove my rating</button>
              </form>
            @endif
          </details>
        @endif
      </div>

      <div class="side">
        <span class="badge">{{ $booking->status_label }}</span>

        @if ($booking->isCancellableBy(auth()->user()))
          <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                onsubmit="return confirm('Call off this booking?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-text btn-sm">Call it off</button>
          </form>
        @endif
      </div>
    </div>
  @empty
    <div class="nothing-here">
      <h2 class="display-3" style="font-size:18px;">Nothing booked yet</h2>
      <p class="text-dim mt-8" style="max-width:420px; margin-left:auto; margin-right:auto;">
        Pick a tutor from the directory, choose a time from their calendar,
        and the request appears here while you wait for their answer.
      </p>
      <a href="{{ route('tutors.index') }}" class="btn btn-ghost btn-sm mt-16">Browse tutors</a>
    </div>
  @endforelse

@endif

@endsection
