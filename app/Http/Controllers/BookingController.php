<?php

namespace App\Http\Controllers;

use App\Models\Availability;
use App\Models\Booking;
use App\Models\TutorProfile;
use App\Models\User;
use App\Support\BookingAlerts;
use App\Support\BookingMailer;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tutor Scheduling, the booking half (FR12, FR13). */
class BookingController extends Controller
{
    /** How soon before a session a request may still be made, in hours. */
    public const NOTICE_HOURS = 2;

    /** Bookings page for both students and tutors. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $mine = Booking::query()
            ->where('student_id', $user->id)
            ->with(['availability', 'tutor', 'review'])
            ->latest('id')
            ->get();

        $isTutor = $user->isTutor();

        $incoming = $isTutor
            ? Booking::query()
                ->where('tutor_id', $user->id)
                ->with(['availability', 'student'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest('id')
                ->get()
            : collect();

        // Opening this page marks the answers, and any cancellations, as seen.
        $this->markAnswersSeen($user);

        if ($isTutor) {
            $this->markCancellationsSeen($user);
        }

        return view('bookings.index', [
            'mine' => $mine,
            'incoming' => $incoming,
            'isTutor' => $isTutor,
            'view' => $request->query('view') === 'requests' && $isTutor ? 'requests' : 'mine',
            'upcoming' => $this->upcomingFor($mine, $incoming),
        ]);
    }

    /** The most slots one request may ask for at once. */
    public const MAX_PICKS = 10;

    /** Ask for one or more slots (FR12). Each slot becomes its own booking. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'availability_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_PICKS],
            'availability_ids.*' => ['integer', 'distinct', 'exists:availabilities,id'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:'.Availability::MAX_CAPACITY],
            'mode' => ['required', Rule::in(TutorProfile::MODES)],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'availability_ids.required' => 'Please choose at least one time slot from the calendar.',
            'availability_ids.max' => 'Please choose up to '.self::MAX_PICKS.' slots at a time.',
            'availability_ids.*.exists' => 'One of those slots is no longer on the calendar. Please choose again.',
            'party_size.min' => 'At least 1 person must attend.',
            'party_size.max' => 'A slot takes at most '.Availability::MAX_CAPACITY.' people.',
            'mode.required' => 'Please say whether you want the lessons online or in person.',
            'mode.in' => 'Please choose online or in person.',
        ]);

        $party = (int) ($validated['party_size'] ?? 1);

        $slots = Availability::query()
            ->with('tutorProfile')
            ->whereKey($validated['availability_ids'])
            ->orderBy('starts_at')
            ->get();

        $made = [];
        $problems = [];

        foreach ($slots as $slot) {
            $outcome = $this->bookOne($slot, $user, $validated['mode'], $validated['message'] ?? null, $party);

            if ($outcome instanceof Booking) {
                $made[] = $outcome;
            } else {
                $problems[] = $slot->when_label.': '.$outcome;
            }
        }

        if ($made === []) {
            return back()
                ->withInput()
                ->withErrors(['availability_ids' => implode(' ', $problems)]);
        }

        BookingAlerts::forget($user);

        foreach ($made as $booking) {
            BookingMailer::send($booking, 'requested');
        }

        $tutorName = $slots->first()?->tutorProfile?->display_name ?? 'the tutor';
        $message = count($made) === 1
            ? 'Your request for '.$made[0]->when_label.' has been sent to '.$tutorName.'.'
            : 'Your requests for '.count($made).' slots have been sent to '.$tutorName.'.';

        if ($party > 1) {
            $message .= ' Each is for '.$party.' people.';
        }

        $message .= ' You will see the answers here.';

        if ($problems !== []) {
            $message .= ' Not sent: '.implode(' ', $problems);
        }

        return redirect()
            ->route('bookings.index')
            ->with('status', $message);
    }

    /**
     * Book one slot, or say why it cannot be booked.
     *
     * @return Booking|string  the new booking, or the reason it was not made
     */
    private function bookOne(Availability $slot, User $user, string $mode, ?string $message, int $party): Booking|string
    {
        $profile = $slot->tutorProfile;

        if ($profile === null) {
            return 'that slot no longer belongs to a tutor listing.';
        }

        if ($profile->user_id === $user->id) {
            return 'that is your own slot.';
        }

        if (! $slot->allowsMode($mode)) {
            return 'it is only offered '.strtolower($slot->mode_label).'.';
        }

        if ($slot->starts_at->lt(now()->addHours(self::NOTICE_HOURS))) {
            return 'it starts too soon; tutors need at least '.self::NOTICE_HOURS.' hours notice.';
        }

        try {
            return DB::transaction(function () use ($slot, $profile, $user, $mode, $message, $party) {
                // The slot row is locked, so two students cannot both take the last places.
                $locked = Availability::query()->whereKey($slot->id)->lockForUpdate()->first();
                $locked->load('heldBy');

                if ($locked->isHeldBy($user)) {
                    return 'you have already asked for it.';
                }

                $left = $locked->seatsLeft();

                if ($left < $party) {
                    return $left === 0
                        ? 'every place has been taken.'
                        : 'only '.$left.' '.($left === 1 ? 'place is' : 'places are').' left, for '.$party.' people.';
                }

                $booking = new Booking([
                    'availability_id' => $locked->id,
                    'student_id' => $user->id,
                    'tutor_id' => $profile->user_id,
                    'status' => 'pending',
                    'mode' => $mode,
                    'party_size' => $party,
                    'message' => $message,
                    'held_slot' => $locked->seatKey($locked->nextHoldNumber()),
                ]);

                $booking->save();

                return $booking;
            });
        } catch (QueryException) {
            return 'somebody booked it moments before you did.';
        }
    }

    // The tutor's answer (FR13)

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $this->authoriseTutor($booking);

        $validated = $request->validate([
            'response_note' => ['nullable', 'string', 'max:500'],
        ]);

        $booking->update([
            'status' => 'approved',
            'reviewed_at' => now(),
            'response_note' => $validated['response_note'] ?? null,
            // The hold stays: a confirmed lesson keeps its slot.
            'student_seen_at' => null,
        ]);

        BookingAlerts::forget($request->user());
        BookingMailer::send($booking, 'approved');

        return redirect()
            ->route('bookings.index', ['view' => 'requests'])
            ->with('status', 'Confirmed. '.($booking->student?->name ?? 'The student')
                .' has been told the lesson on '.$booking->when_label.' is going ahead.');
    }

    /** Decline a request, which releases the slot back to the calendar. */
    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $this->authoriseTutor($booking);

        $validated = $request->validate([
            'response_note' => ['required', 'string', 'max:500'],
        ], [
            'response_note.required' => 'Please say why, so the student knows whether to ask again.',
        ]);

        $booking->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'response_note' => $validated['response_note'],
            'held_slot' => null,
            'student_seen_at' => null,
        ]);

        BookingAlerts::forget($request->user());
        BookingMailer::send($booking, 'rejected');

        return redirect()
            ->route('bookings.index', ['view' => 'requests'])
            ->with('status', 'Declined, and the reason has been sent. That slot is back on your calendar.');
    }

    /** A student cancels their own booking, freeing the slot. */
    public function cancel(Booking $booking): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($booking->isCancellableBy($user), 403);

        $booking->update([
            'status' => 'cancelled',
            'held_slot' => null,
            'student_seen_at' => now(),
            'tutor_seen_at' => null,
        ]);

        BookingAlerts::forget($user);
        BookingMailer::send($booking, 'cancelled');

        return redirect()
            ->route('bookings.index')
            ->with('status', 'That booking has been called off and the slot given back to the tutor.');
    }

    // Helpers

    /** Only the tutor the request was sent to may answer it, and only once. */
    private function authoriseTutor(Booking $booking): void
    {
        abort_unless($booking->belongsToTutor(Auth::user()), 403);
        abort_unless($booking->isPending(), 409, 'That request has already been answered.');
    }

    /** Stamp the answers a student has now seen, so the bell empties. */
    private function markAnswersSeen(User $user): void
    {
        Booking::query()
            ->where('student_id', $user->id)
            ->unseenByStudent()
            ->update(['student_seen_at' => now()]);

        BookingAlerts::forget($user);
    }

    /** Stamp the cancellations a tutor has now seen, so the bell empties. */
    private function markCancellationsSeen(User $user): void
    {
        Booking::query()
            ->where('tutor_id', $user->id)
            ->cancelledUnseenByTutor()
            ->update(['tutor_seen_at' => now()]);

        BookingAlerts::forget($user);
    }

    /**
     * The next few confirmed sessions, from either side, soonest first.
     *
     * @param  Collection<int, Booking>  $mine
     * @param  Collection<int, Booking>  $incoming
     * @return Collection<int, Booking>
     */
    private function upcomingFor(Collection $mine, Collection $incoming): Collection
    {
        return $mine->concat($incoming)
            ->filter(fn (Booking $booking): bool => $booking->isApproved()
                && $booking->availability !== null
                && ! $booking->availability->hasPassed())
            ->unique('id')
            ->sortBy(fn (Booking $booking) => $booking->availability->starts_at)
            ->take(4)
            ->values();
    }
}
