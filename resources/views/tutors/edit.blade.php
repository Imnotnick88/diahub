@extends('layouts.app')

@section('title', 'My tutor listing — DiaHub')
@section('topbar-eyebrow', 'TUTOR SCHEDULING')
@section('topbar-title', 'My listing')

@push('styles')
<style>
  .two-up{ display:grid; grid-template-columns:minmax(0,1.15fr) minmax(0,1fr); gap:24px; align-items:start; }
  @media(max-width:900px){ .two-up{ grid-template-columns:1fr; } }

  .how-boxes{ display:flex; gap:20px; flex-wrap:wrap; }
  .how-boxes label{ display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer; }

  .slot-row{
    display:flex; align-items:center; gap:14px; padding:12px 14px;
    border:1px solid var(--line); border-radius:var(--radius-m);
  }
  .slot-row + .slot-row{ margin-top:8px; }
  .slot-row.is-booked{ border-color:var(--line-strong); }
  .slot-row .at{ font-family:var(--font-mono); font-size:12.5px; white-space:nowrap; }
  .slot-row .sub{ font-size:11px; color:var(--white-faint); margin-top:3px; }
  .slot-row form{ margin:0; }

  .inline-fields{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:14px; }
  @media(max-width:520px){ .inline-fields{ grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Tutor Scheduling</div>
    <h1 class="display-2 mt-12">My listing</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      What students see in the directory, and the slots they are able to
      ask for.
    </p>
  </div>

  <div class="flex gap-10">
    <a href="{{ route('bookings.index', ['view' => 'requests']) }}" class="btn btn-ghost btn-sm">
      Booking requests
      @if ($pendingRequests > 0)
        <span class="badge badge-fill" style="margin-left:7px;">{{ $pendingRequests }}</span>
      @endif
    </a>
    @if ($profile)
      <a href="{{ route('tutors.show', $profile) }}" class="btn btn-ghost btn-sm">View as a student</a>
    @endif
  </div>
</div>

@if ($profile && ! $profile->is_listed)
  <div class="card mb-24" style="border-color:rgba(255,107,87,.35);">
    <div class="flex items-center gap-14" style="flex-wrap:wrap;">
      <span class="badge">Hidden</span>
      <span class="text-dim" style="font-size:13px; flex:1; min-width:220px;">
        You are not in the tutor directory at the moment. Nothing has been
        deleted, and any booking already confirmed still stands.
      </span>
      <form method="POST" action="{{ route('tutors.listing') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">Go back on the directory</button>
      </form>
    </div>
  </div>
@endif

<div class="two-up">

  {{-- The listing itself (FR10) --}}
  <div class="card">
    <div class="eyebrow mb-16">{{ $profile ? 'Your details' : 'Set up your listing' }}</div>

    <form method="POST" action="{{ route('tutors.save') }}">
      @csrf

      <x-field name="display_name" label="Name students see"
               hint="— it need not match your account name">
        <input type="text" id="display_name" name="display_name" maxlength="80" required
               placeholder="Coach Priya"
               value="{{ old('display_name', $profile?->display_name) }}">
      </x-field>

      <x-field name="headline" label="Specialty" hint="(optional, one line)">
        <input type="text" id="headline" name="headline" maxlength="120"
               placeholder="Competition freestyle and 2-diabolo synchronisation"
               value="{{ old('headline', $profile?->headline) }}">
      </x-field>

      <x-field name="bio" label="About your teaching">
        <textarea id="bio" name="bio" rows="4" maxlength="2000" required
                  placeholder="Who you teach, how a lesson runs, what a student should bring.">{{ old('bio', $profile?->bio) }}</textarea>
      </x-field>

      <div class="inline-fields">
        <x-field name="skill_level" label="Level you mainly teach">
          <select id="skill_level" name="skill_level" required>
            @foreach (\App\Models\TutorProfile::SKILL_LEVELS as $option)
              <option value="{{ $option }}" @selected(old('skill_level', $profile?->skill_level) === $option)>
                {{ ucfirst($option) }}
              </option>
            @endforeach
          </select>
        </x-field>

        <x-field name="years_teaching" label="Years teaching" hint="(optional)">
          <input type="number" id="years_teaching" name="years_teaching" min="0" max="70"
                 inputmode="numeric"
                 value="{{ old('years_teaching', $profile?->years_teaching) }}">
        </x-field>
      </div>

      <div class="inline-fields">
        <x-field name="location" label="City or town">
          <input type="text" id="location" name="location" maxlength="80" required
                 placeholder="Kuala Lumpur"
                 value="{{ old('location', $profile?->location) }}">
        </x-field>

        <x-field name="hourly_rate" label="Rate per hour" hint="(optional, RM)">
          <input type="number" id="hourly_rate" name="hourly_rate" min="0"
                 max="{{ \App\Http\Requests\TutorProfileRequest::RATE_CEILING }}"
                 inputmode="numeric" placeholder="60"
                 value="{{ old('hourly_rate', $profile?->hourly_rate) }}">
        </x-field>
      </div>

      <x-field name="offers_online" label="How you teach">
        <div class="how-boxes" style="padding-top:4px;">
          <label>
            <input type="checkbox" name="offers_online" value="1"
                   @checked(old('offers_online', $profile?->offers_online ?? true))>
            <span>Online</span>
          </label>
          <label>
            <input type="checkbox" name="offers_in_person" value="1"
                   @checked(old('offers_in_person', $profile?->offers_in_person ?? false))>
            <span>In person</span>
          </label>
        </div>
      </x-field>

      <p class="text-faint" style="font-size:11px; margin-top:-6px;">
        The rate is shown to students as a guide. DiaHub takes no payment:
        the fee is settled between you and the student.
      </p>

      <div class="flex gap-10 mt-24" style="flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">
          {{ $profile ? 'Save changes' : 'Publish my listing' }}
        </button>
        <a href="{{ route('tutors.index') }}" class="btn btn-ghost">Back to the directory</a>
      </div>
    </form>

    @if ($profile && $profile->is_listed)
      <div class="string-divider mt-24 mb-16"></div>
      <form method="POST" action="{{ route('tutors.listing') }}">
        @csrf
        <button type="submit" class="btn btn-text btn-sm">Take me off the directory for now</button>
      </form>
    @endif
  </div>

  {{-- Slots (FR11) --}}
  <div>
    @if (! $profile)

      <div class="card">
        <div class="eyebrow mb-16">Slots</div>
        <p class="text-dim" style="font-size:13px; line-height:1.7;">
          Slots can be opened once the listing has been published. Fill in
          the form and save it, and the calendar appears here.
        </p>
      </div>

    @else

      <div class="card mb-24">
        <div class="eyebrow mb-16">Open a slot</div>

        <form method="POST" action="{{ route('tutors.slots.store') }}">
          @csrf

          <div class="inline-fields">
            <x-field name="slot_date" label="Date">
              <input type="date" id="slot_date" name="slot_date" required
                     min="{{ now()->toDateString() }}"
                     max="{{ now()->addMonths(\App\Http\Requests\AvailabilityRequest::HORIZON_MONTHS)->toDateString() }}"
                     value="{{ old('slot_date', now()->toDateString()) }}">
            </x-field>

            <x-field name="slot_time" label="Start time">
              <input type="time" id="slot_time" name="slot_time" required
                     value="{{ old('slot_time', '19:00') }}">
            </x-field>
          </div>

          <div class="inline-fields">
            <x-field name="minutes" label="Length">
              <select id="minutes" name="minutes" required>
                @foreach (\App\Models\Availability::LENGTHS as $length)
                  <option value="{{ $length }}" @selected((int) old('minutes', 60) === $length)>
                    {{ $length < 60 ? $length.' minutes' : ($length % 60 === 0 ? intdiv($length, 60).' hour'.(intdiv($length, 60) === 1 ? '' : 's') : intdiv($length, 60).' hr '.($length % 60).' min') }}
                  </option>
                @endforeach
              </select>
            </x-field>

            <x-field name="mode" label="Offered as">
              <select id="mode" name="mode" required>
                @foreach (\App\Models\Availability::MODES as $option)
                  <option value="{{ $option }}" @selected(old('mode') === $option)>
                    {{ $option === 'either' ? 'Either, student chooses' : \App\Models\TutorProfile::labelForMode($option) }}
                  </option>
                @endforeach
              </select>
            </x-field>
          </div>

          <x-field name="repeat_weeks" label="Repeat" hint="(each date can still be withdrawn on its own, for a holiday)">
            <select id="repeat_weeks" name="repeat_weeks">
              <option value="1" @selected((int) old('repeat_weeks', 1) === 1)>Just this date</option>
              @for ($weeks = 2; $weeks <= \App\Http\Requests\AvailabilityRequest::REPEAT_MAX_WEEKS; $weeks++)
                <option value="{{ $weeks }}" @selected((int) old('repeat_weeks', 1) === $weeks)>
                  Every week, same day and time, for {{ $weeks }} weeks
                </option>
              @endfor
            </select>
          </x-field>

          <x-field name="capacity" label="Places" hint="(1 for a private lesson, more for a group)">
            <input type="number" id="capacity" name="capacity" required inputmode="numeric"
                   min="1" max="{{ \App\Models\Availability::MAX_CAPACITY }}" step="1"
                   value="{{ old('capacity', 1) }}" style="max-width:120px;">
          </x-field>

          <x-field name="note" label="Where, or anything else" hint="(optional)">
            <input type="text" id="note" name="note" maxlength="160"
                   placeholder="Taman Desa community hall"
                   value="{{ old('note') }}">
          </x-field>

          <button type="submit" class="btn btn-primary btn-sm mt-8">Open slot</button>
        </form>
      </div>

      <div class="card">
        <div class="flex justify-between items-center mb-16">
          <div class="eyebrow">Upcoming slots</div>
          <span class="badge">{{ $slots->count() }}</span>
        </div>

        @php($seriesSeen = [])
        @forelse ($slots as $slot)
          @php($holder = $slot->heldBy->first())
          @php($taken = $slot->heldBy->count())

          <div class="slot-row {{ $holder ? 'is-booked' : '' }}">
            <div style="flex:1; min-width:0;">
              <div class="at">{{ $slot->when_label }}</div>
              <div class="sub">
                {{ $slot->length_label }} &middot; {{ $slot->mode_label }} &middot; {{ $slot->capacity_label }}@if ($slot->isWeekly()) &middot; weekly @endif @if ($slot->note) &middot; {{ $slot->note }} @endif
              </div>
              {{-- The first date of a weekly repeat offers to withdraw the rest together. --}}
              @if ($slot->isWeekly() && ! in_array($slot->series, $seriesSeen, true))
                @php($seriesSeen[] = $slot->series)
                @php($seriesLeft = $slots->where('series', $slot->series)->count())
                @if ($seriesLeft > 1)
                  <form method="POST" action="{{ route('tutors.series.destroy', $slot->series) }}" class="mt-8"
                        onsubmit="return confirm('Withdraw every open date in this weekly repeat? Booked dates are kept.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-text btn-sm" style="padding-left:0;">
                      Withdraw the open dates in this weekly repeat
                    </button>
                  </form>
                @endif
              @endif
              @if ($slot->isGroup() && $taken > 0)
                <div class="sub">
                  {{ $slot->heldBy->map(fn ($booking) => ($booking->student?->name ?? 'a student').($booking->party_size > 1 ? ' +'.($booking->party_size - 1) : '').($booking->isApproved() ? '' : ' (requested)'))->implode(', ') }}
                </div>
              @endif
            </div>

            @if ($holder && $slot->isGroup())
              <span class="badge">{{ $slot->seatsTaken() }} of {{ $slot->capacity }} places taken</span>
            @elseif ($holder)
              <span class="badge">
                {{ $holder->isApproved() ? 'Confirmed' : 'Requested' }}:
                {{ $holder->student?->name ?? 'a student' }}
              </span>
            @else
              <span class="badge">Open</span>

              <form method="POST" action="{{ route('tutors.slots.destroy', $slot) }}"
                    onsubmit="return confirm('Withdraw this slot?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-text btn-sm">Withdraw</button>
              </form>
            @endif
          </div>
        @empty
          <p class="text-dim" style="font-size:13px;">
            Nothing is open yet. Students can only ask for times that appear
            here, so the calendar stays empty until a slot is added.
          </p>
        @endforelse

        @if ($passedCount > 0)
          <p class="text-faint mt-16" style="font-size:11px;">
            {{ $passedCount }} past {{ Str::plural('slot', $passedCount) }}
            {{ $passedCount === 1 ? 'is' : 'are' }} kept out of this list but
            not deleted, so the bookings made against them still read correctly.
          </p>
        @endif
      </div>

    @endif
  </div>

</div>

@endsection
