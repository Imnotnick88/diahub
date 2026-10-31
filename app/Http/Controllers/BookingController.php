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

    /** Ask for a slot (FR12). */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'availability_id' => ['required', 'integer', 'exists:availabilities,id'],
            'mode' => ['required', Rule::in(TutorProfile::MODES)],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'availability_id.required' => 'Please choose a time slot from the calendar.',
            'availability_id.exists' => 'That slot is no longer on the calendar. Please choose another.',
            'mode.required' => 'Please say whether you want the lesson online or in person.',
            'mode.in' => 'Please choose online or in person.',
        ]);

        $slot = Availability::query()
            ->with('tutorProfile')
            ->findOrFail($validated['availability_id']);

        $profile = $slot->tutorProfile;

        if ($profile === null) {
            return back()->withErrors(['availability_id' => 'That slot no longer belongs to a tutor listing.']);
        }

        if ($profile->user_id === $user->id) {
            return back()->withErrors(['availability_id' => 'That is your own slot. You cannot book a lesson with yourself.']);
        }

        if (! $slot->allowsMode($validated['mode'])) {
            return back()->withErrors(['mode' => 'That slot is not offered '.strtolower($slot->mode_label).'.']);
        }

        if ($slot->starts_at->lt(now()->addHours(self::NOTICE_HOURS))) {
            return back()->withErrors(['availability_id' => 'That slot starts too soon to be booked. Please give the tutor at least '.self::NOTICE_HOURS.' hours notice.']);
        }

        try {
            $booking = DB::transaction(function () use ($slot, $profile, $user, $validated) {
                $booking = new Booking([
                    'availability_id' => $slot->id,
                    'student_id' => $user->id,
                    'tutor_id' => $profile->user_id,
                    'status' => 'pending',
                    'mode' => $validated['mode'],
                    'message' => $validated['message'] ?? null,
                    'held_slot' => $slot->id,
                ]);

                $booking->save();

                return $booking;
            });
        } catch (QueryException) {
            // The unique index refused it, so somebody reached that slot first.
            return back()
                ->withInput()
                ->withErrors(['availability_id' => 'Somebody booked that slot moments before you did. Please choose another time.']);
        }

        BookingAlerts::forget($user);
        BookingMailer::send($booking, 'requested');

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Your request for '.$booking->when_label.' has been sent to '
                .$profile->display_name.'. You will see the answer here.');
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
