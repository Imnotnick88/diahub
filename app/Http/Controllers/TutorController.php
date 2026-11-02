<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailabilityRequest;
use App\Http\Requests\TutorProfileRequest;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Tutor Scheduling, the tutor's half (FR10, FR11). */
class TutorController extends Controller
{
    /** How many days the calendar shows at once (Figure 4.28). */
    public const WEEK_LENGTH = 7;

    /** How far either way the week arrows may travel, in weeks. */
    public const WEEKS_AHEAD = 12;

    public const WEEKS_BACK = 1;

    // The directory

    /** Every listed tutor (FR10). */
    public function index(Request $request): View
    {
        $level = $request->query('level');
        $mode = $request->query('mode');
        $term = $request->query('q');

        $tutors = TutorProfile::query()
            ->listed()
            ->level($level)
            ->mode($mode)
            ->search($term)
            ->with('owner')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withCount(['availabilities as open_slots' => function ($query) {
                $query->upcoming()->hasSeatsLeft();
            }])
            ->orderByDesc('open_slots')
            ->orderBy('display_name')
            ->get();

        return view('tutors.index', [
            'tutors' => $tutors,
            'level' => in_array($level, TutorProfile::SKILL_LEVELS, true) ? $level : 'all',
            'mode' => in_array($mode, TutorProfile::MODES, true) ? $mode : 'all',
            'term' => is_string($term) ? $term : '',
            'totalListed' => TutorProfile::query()->listed()->count(),
            'mine' => $this->profileFor(Auth::user()),
        ]);
    }

    /** One tutor, with a week or a month of their calendar (FR11). */
    public function show(Request $request, TutorProfile $profile): View
    {
        $monday = $this->mondayFor($request->query('week'));
        $view = $request->query('view') === 'month' ? 'month' : 'week';

        $profile->load('owner')->loadAvg('reviews', 'rating')->loadCount('reviews');

        $data = [
            'profile' => $profile,
            'reviews' => $profile->reviews()->with('student')->latest()->get(),
            'view' => $view,
            'monday' => $monday,
            'openCount' => $this->openSlotCount($profile),
            'pickedDay' => $this->pickedDay($request->query('day'), $monday),
        ];

        if ($view === 'month') {
            // A month opened from a week shows the month that week starts in.
            $month = $this->monthFor($request->query('month'), $monday);

            $data += [
                'month' => $month,
                'monthDays' => $this->monthFrom($month, $profile),
                'previousMonth' => $this->stepMonth($month, -1),
                'nextMonth' => $this->stepMonth($month, 1),
            ];
        } else {
            $data += [
                'days' => $this->weekFrom($monday, $profile),
                'previousWeek' => $this->stepWeek($monday, -1),
                'nextWeek' => $this->stepWeek($monday, 1),
            ];
        }

        return view('tutors.show', $data);
    }

    // A tutor's own listing (FR10)

    /** The page on which a tutor writes their listing and opens slots. */
    public function edit(): View
    {
        $user = Auth::user();
        $profile = $this->profileFor($user);

        return view('tutors.edit', [
            'profile' => $profile,
            'slots' => $profile === null
                ? collect()
                : $profile->availabilities()
                    ->upcoming()
                    ->chronological()
                    ->with(['heldBy.student'])
                    ->get(),
            'passedCount' => $profile === null
                ? 0
                : $profile->availabilities()->where('starts_at', '<', now())->count(),

            // So the page can link to waiting bookings (FR13).
            'pendingRequests' => self::pendingCountFor($user),
        ]);
    }

    /** Create or replace the listing. */
    public function save(TutorProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $this->profileFor($user);
        $isNew = $profile === null;

        if ($isNew) {
            $profile = new TutorProfile();
            $profile->user_id = $user->id;
        }

        $profile->fill($request->profile());
        $profile->save();

        $this->withdrawSlotsThatNoLongerFit($profile);

        return redirect()
            ->route('tutors.edit')
            ->with('status', $isNew
                ? 'Your tutor listing is live. Open some slots below and students can start booking.'
                : 'Your tutor listing has been updated.');
    }

    /** Take the listing off the directory, or put it back. */
    public function toggleListing(): RedirectResponse
    {
        $profile = $this->profileFor(Auth::user());

        abort_if($profile === null, 404);

        $profile->is_listed = ! $profile->is_listed;
        $profile->save();

        return redirect()
            ->route('tutors.edit')
            ->with('status', $profile->is_listed
                ? 'You are back in the tutor directory.'
                : 'You have been taken off the directory. Nothing has been deleted, and bookings already confirmed still stand.');
    }

    // Slots (FR11)

    public function storeSlot(AvailabilityRequest $request): RedirectResponse
    {
        $profile = $this->profileFor($request->user());

        abort_if($profile === null, 404);

        $base = $request->slot();
        $weeks = $request->repeatWeeks();

        // Slots opened together share a series, so the rest can be withdrawn in one go.
        $series = $weeks > 1 ? (string) Str::uuid() : null;
        $opened = [];
        $skipped = [];

        DB::transaction(function () use ($profile, $base, $weeks, $series, &$opened, &$skipped) {
            for ($week = 0; $week < $weeks; $week++) {
                $start = $base['starts_at']->copy()->addWeeks($week);

                // The first date was checked by the form; later ones may clash with slots already open.
                if ($week > 0 && $this->clashes($profile, $start, $base['minutes'])) {
                    $skipped[] = $start;

                    continue;
                }

                $slot = new Availability(['starts_at' => $start, 'series' => $series] + $base);
                $slot->tutor_profile_id = $profile->id;
                $slot->save();

                $opened[] = $slot;
            }
        });

        $first = $opened[0];

        if (count($opened) === 1 && $skipped === []) {
            $message = 'Slot opened for '.$first->when_label.'.';
        } else {
            $last = end($opened);
            $message = 'Opened '.count($opened).' '.$first->starts_at->format('l').' slots at '
                .$first->starts_at->format('g:i A').', from '.$first->starts_at->format('j M')
                .' to '.$last->starts_at->format('j M Y').'.';
        }

        if ($skipped !== []) {
            $message .= ' Skipped '.collect($skipped)->map(fn (Carbon $day): string => $day->format('j M'))->implode(', ')
                .', which '.(count($skipped) === 1 ? 'clashes' : 'clash').' with a slot you already have.';
        }

        return redirect()
            ->route('tutors.edit')
            ->with('status', $message);
    }

    /** Withdraw every open date left in a weekly repeat. Booked dates are kept. */
    public function destroySeries(string $series): RedirectResponse
    {
        $profile = $this->profileFor(Auth::user());

        abort_if($profile === null, 404);

        $slots = $profile->availabilities()
            ->where('series', $series)
            ->upcoming()
            ->withCount('heldBy')
            ->get();

        abort_if($slots->isEmpty(), 404);

        $open = $slots->where('held_by_count', 0);
        $booked = $slots->count() - $open->count();

        Availability::query()->whereKey($open->modelKeys())->delete();

        $message = 'Withdrew '.$open->count().' open '.Str::plural('date', $open->count()).' from that weekly repeat.';

        if ($booked > 0) {
            $message .= ' '.$booked.' booked '.Str::plural('date', $booked).' '.($booked === 1 ? 'was' : 'were')
                .' kept. Decline those bookings first if they should go too.';
        }

        return redirect()
            ->route('tutors.edit')
            ->with('status', $message);
    }

    /** Whether a new slot at this time would overlap one the tutor already has. */
    private function clashes(TutorProfile $profile, Carbon $start, int $minutes): bool
    {
        return $profile->availabilities()
            ->whereDate('starts_at', $start->toDateString())
            ->get()
            ->contains(fn (Availability $existing): bool => $existing->overlaps($start, $minutes));
    }

    /** Withdraw a slot. */
    public function destroySlot(Availability $slot): RedirectResponse
    {
        $profile = $this->profileFor(Auth::user());

        abort_if($profile === null || $slot->tutor_profile_id !== $profile->id, 403);

        if ($slot->heldBy()->exists()) {
            return redirect()
                ->route('tutors.edit')
                ->withErrors(['slot' => 'That slot is booked. Decline the booking first, so the student is told, and the slot can then be withdrawn.']);
        }

        $when = $slot->when_label;
        $slot->delete();

        return redirect()
            ->route('tutors.edit')
            ->with('status', 'The slot on '.$when.' has been withdrawn.');
    }

    // Building a month

    /** The first day of the month being looked at, kept within reach of the week arrows. */
    private function monthFor(mixed $asked, Carbon $monday): Carbon
    {
        [$first, $last] = $this->monthRange();
        $month = $monday->copy()->startOfMonth();

        if (is_string($asked) && preg_match('/^\d{4}-\d{2}$/', $asked)) {
            try {
                $month = Carbon::createFromFormat('Y-m-d', $asked.'-01')->startOfMonth();
            } catch (\Throwable) {
                // Falls back to the week's month.
            }
        }

        return $month->lt($first) ? $first : ($month->gt($last) ? $last : $month);
    }

    /**
     * The earliest and latest months that hold a reachable week.
     *
     * @return array{0:Carbon, 1:Carbon}
     */
    private function monthRange(): array
    {
        $thisMonday = now()->startOfWeek();

        return [
            $thisMonday->copy()->subWeeks(self::WEEKS_BACK)->startOfMonth(),
            $thisMonday->copy()->addWeeks(self::WEEKS_AHEAD)->addDays(6)->startOfMonth(),
        ];
    }

    /** The month n steps away as "Y-m", or null if out of range. */
    private function stepMonth(Carbon $month, int $steps): ?string
    {
        [$first, $last] = $this->monthRange();
        $target = $month->copy()->addMonthsNoOverflow($steps);

        return $target->lt($first) || $target->gt($last) ? null : $target->format('Y-m');
    }

    /**
     * Whole weeks covering the month, each day with its open and booked slot counts.
     *
     * @return list<array{date:Carbon, inMonth:bool, reachable:bool, open:int, booked:int}>
     */
    private function monthFrom(Carbon $month, TutorProfile $profile): array
    {
        $start = $month->copy()->startOfWeek();
        $end = $month->copy()->endOfMonth()->endOfWeek();
        $thisMonday = now()->startOfWeek();
        $earliest = $thisMonday->copy()->subWeeks(self::WEEKS_BACK);
        $latest = $thisMonday->copy()->addWeeks(self::WEEKS_AHEAD)->addDays(6)->endOfDay();

        $slots = $profile->availabilities()
            ->whereBetween('starts_at', [$start->copy()->startOfDay(), $end])
            ->with('heldBy')
            ->get()
            ->groupBy(fn (Availability $slot): string => $slot->starts_at->toDateString());

        $days = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $onDay = $slots->get($date->toDateString(), collect());

            $days[] = [
                'date' => $date->copy(),
                'inMonth' => $date->month === $month->month,
                'reachable' => $date->betweenIncluded($earliest, $latest),
                'open' => $onDay->filter(fn (Availability $slot): bool => ! $slot->isFull() && ! $slot->hasPassed())->count(),
                'booked' => $onDay->filter(fn (Availability $slot): bool => $slot->heldBy->isNotEmpty())->count(),
            ];
        }

        return $days;
    }

    /** A day picked from the month view, if it falls in the week shown. */
    private function pickedDay(mixed $asked, Carbon $monday): ?Carbon
    {
        if (! is_string($asked) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked)) {
            return null;
        }

        try {
            $day = Carbon::createFromFormat('Y-m-d', $asked)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        return $day->betweenIncluded($monday, $monday->copy()->addDays(6)->endOfDay()) ? $day : null;
    }

    // Building a week

    /** The Monday of the week being looked at. */
    public function mondayFor(mixed $asked): Carbon
    {
        $thisMonday = now()->startOfWeek();

        if (! is_string($asked) || $asked === '') {
            return $thisMonday;
        }

        try {
            $monday = Carbon::createFromFormat('Y-m-d', $asked)->startOfWeek();
        } catch (\Throwable) {
            return $thisMonday;
        }

        $earliest = $thisMonday->copy()->subWeeks(self::WEEKS_BACK);
        $latest = $thisMonday->copy()->addWeeks(self::WEEKS_AHEAD);

        if ($monday->lt($earliest) || $monday->gt($latest)) {
            return $thisMonday;
        }

        return $monday;
    }

    /** URL of the week n steps away, or null if out of range. */
    private function stepWeek(Carbon $monday, int $steps): ?string
    {
        $target = $monday->copy()->addWeeks($steps);
        $thisMonday = now()->startOfWeek();

        if ($target->lt($thisMonday->copy()->subWeeks(self::WEEKS_BACK))) {
            return null;
        }

        if ($target->gt($thisMonday->copy()->addWeeks(self::WEEKS_AHEAD))) {
            return null;
        }

        return $target->toDateString();
    }

    /**
     * One week of the calendar: seven days, each with its slots.
     *
     * @return list<array{date:Carbon, slots:Collection<int, Availability>}>
     */
    public function weekFrom(Carbon $monday, TutorProfile $profile): array
    {
        $slots = $profile->availabilities()
            ->duringWeek($monday)
            ->chronological()
            ->with('heldBy')
            ->get();

        $days = [];

        for ($offset = 0; $offset < self::WEEK_LENGTH; $offset++) {
            $date = $monday->copy()->addDays($offset);

            $days[] = [
                'date' => $date,
                'slots' => $slots->filter(
                    fn (Availability $slot): bool => $slot->starts_at->isSameDay($date)
                )->values(),
            ];
        }

        return $days;
    }

    /** How many slots this tutor has open and unbooked from now on. */
    private function openSlotCount(TutorProfile $profile): int
    {
        return $profile->availabilities()
            ->upcoming()
            ->hasSeatsLeft()
            ->count();
    }

    /** Remove slots for teaching modes the tutor no longer offers. */
    private function withdrawSlotsThatNoLongerFit(TutorProfile $profile): void
    {
        $offered = $profile->modes();

        $profile->availabilities()
            ->upcoming()
            ->whereDoesntHave('heldBy')
            ->get()
            ->each(function (Availability $slot) use ($offered) {
                $needed = $slot->mode === 'either' ? TutorProfile::MODES : [$slot->mode];

                foreach ($needed as $mode) {
                    if (! in_array($mode, $offered, true)) {
                        $slot->delete();

                        return;
                    }
                }
            });
    }

    /** The listing belonging to an account, if it has one. */
    private function profileFor(?User $user): ?TutorProfile
    {
        if ($user === null) {
            return null;
        }

        return TutorProfile::query()->where('user_id', $user->id)->first();
    }

    /** Bookings the tutor still has to answer. */
    public static function pendingCountFor(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        return Booking::query()->where('tutor_id', $user->id)->pending()->count();
    }
}
