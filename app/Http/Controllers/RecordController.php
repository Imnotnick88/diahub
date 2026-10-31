<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordRequest;
use App\Models\Record;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Community Records (FR27, FR28). */
class RecordController extends Controller
{
    /** How many places each board shows before it is cut off. */
    public const BOARD_LENGTH = 10;

    /** The leaderboard (FR28), one board per trick. */
    public function index(Request $request): View
    {
        $boards = $this->boards();
        $chosen = $this->chosenBoard($request->query('trick'), $boards);

        return view('records.index', [
            'boards' => $boards,
            'chosen' => $chosen,
            'standings' => $chosen === null ? collect() : $this->standingsFor($chosen),
            'mine' => $this->mineFor(Auth::user()),
            'totalRecords' => Record::query()->approved()->count(),
            'totalTricks' => $boards->count(),
        ]);
    }

    /** The form for logging one (FR27). */
    public function create(): View
    {
        return view('records.create', [
            'suggestedTricks' => $this->boards()->pluck('trick')->take(8),
        ]);
    }

    public function store(RecordRequest $request): RedirectResponse
    {
        $record = new Record($request->record());
        $record->user_id = $request->user()->id;
        $record->status = 'pending';
        $record->save();

        return redirect()
            ->route('records.index', ['trick' => $record->trick])
            ->with('status', 'Your record has been logged and is waiting to be checked. '
                .'It joins the board once an administrator has watched the video.');
    }

    /** Withdrawing one's own record. */
    public function destroy(Record $record): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($record->isOwnedBy($user) || ($user !== null && $user->isAdmin()), 403);

        $trick = $record->trick;
        $record->delete();

        return redirect()
            ->route('records.index', ['trick' => $trick])
            ->with('status', 'That record has been removed.');
    }

    // Working the boards out

    /**
     * Every trick with an approved record, with its count and best score.
     *
     * @return Collection<int, object>
     */
    private function boards(): Collection
    {
        return Record::query()
            ->approved()
            ->selectRaw('trick_key, MIN(trick) as trick, COUNT(*) as entries, MAX(catches) as best')
            ->groupBy('trick_key')
            ->orderByDesc('entries')
            ->orderBy('trick')
            ->get();
    }

    /**
     * The board being viewed: the one asked for, or the busiest.
     *
     * @param  Collection<int, object>  $boards
     */
    private function chosenBoard(?string $asked, Collection $boards): ?string
    {
        if ($boards->isEmpty()) {
            return null;
        }

        if ($asked !== null) {
            $key = Record::keyFor($asked);
            $match = $boards->firstWhere('trick_key', $key);

            if ($match !== null) {
                return $match->trick;
            }
        }

        return $boards->first()->trick;
    }

    /**
     * Standings on one board: each person's best, best first.
     *
     * @return Collection<int, Record>
     */
    private function standingsFor(string $trick): Collection
    {
        return Record::query()
            ->approved()
            ->onBoard($trick)
            ->with('user')
            ->ranked()
            ->get()
            ->unique('user_id')
            ->take(self::BOARD_LENGTH)
            ->values();
    }

    /**
     * Everything the signed-in person has logged, in any state.
     *
     * @return Collection<int, Record>
     */
    private function mineFor(?User $user): Collection
    {
        if ($user === null) {
            return collect();
        }

        return Record::query()
            ->where('user_id', $user->id)
            ->orderByDesc('achieved_on')
            ->orderByDesc('id')
            ->get();
    }
}
