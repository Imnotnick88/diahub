<?php

namespace App\Http\Controllers;

use App\Models\DiaboloProfile;
use App\Models\Record;
use App\Models\Tutorial;
use App\Models\TutorApplication;
use App\Models\TutorialChangeRequest;
use App\Models\TutorProfile;
use App\Models\User;
use App\Support\TutorialEnricher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The Admin Panel module (FR29/FR30). */
class AdminPanelController extends Controller
{
    public function __construct(private readonly TutorialEnricher $enricher)
    {
    }

    /** The tabs of the panel, each holding one review queue. */
    public const TABS = ['overview', 'applications', 'profiles', 'records', 'tutorials'];

    /** How many submissions are shown per page in a queue. */
    public const PER_PAGE = 10;

    /** The panel: an overview, plus one tab per review queue. */
    public function index(Request $request): View|RedirectResponse
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';

        // The counts are shown on every tab, so they are always worked out.
        $counts = [
            'applications' => TutorApplication::query()->pending()->count(),
            'profiles' => DiaboloProfile::query()->pending()->count(),
            'records' => Record::query()->pending()->count(),
            'tutorials' => TutorialChangeRequest::query()->pending()->count(),
        ];

        $data = [
            'tab' => $tab,
            'counts' => $counts,
            'tutorialCount' => Tutorial::count(),
            'userCount' => User::count(),
            'reviewCount' => app(\App\Support\SuspicionScanner::class)->scan()->count(),
        ];

        // Only the open tab's queue is loaded, a page at a time.
        $queue = null;

        if ($tab === 'applications') {
            $queue = $data['pendingApplications'] = TutorApplication::query()
                ->with('applicant')
                ->pending()
                ->oldest()
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            $data['reviewedApplications'] = TutorApplication::query()
                ->with(['applicant', 'reviewer'])
                ->reviewed()
                ->latest('reviewed_at')
                ->take(10)
                ->get();
        } elseif ($tab === 'profiles') {
            $queue = $data['pendingProfiles'] = DiaboloProfile::query()
                ->with('owner')
                ->pending()
                ->oldest()
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            $data['reviewedProfiles'] = DiaboloProfile::query()
                ->with(['owner', 'reviewer'])
                ->reviewed()
                ->latest('reviewed_at')
                ->take(10)
                ->get();
        } elseif ($tab === 'records') {
            $queue = $data['pendingRecords'] = Record::query()
                ->with('user')
                ->pending()
                ->oldest()
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            $data['reviewedRecords'] = Record::query()
                ->with(['user', 'reviewer'])
                ->whereNotNull('reviewed_at')
                ->latest('reviewed_at')
                ->take(10)
                ->get();
        } elseif ($tab === 'tutorials') {
            $queue = $data['pending'] = TutorialChangeRequest::query()
                ->with(['tutorial', 'requester'])
                ->pending()
                ->oldest()
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            $data['reviewed'] = TutorialChangeRequest::query()
                ->with(['tutorial', 'requester', 'reviewer'])
                ->reviewed()
                ->latest('reviewed_at')
                ->take(20)
                ->get();
        } else {
            // The overview shows how long the oldest item in each queue has waited.
            $data['oldest'] = [
                'applications' => TutorApplication::query()->pending()->min('created_at'),
                'profiles' => DiaboloProfile::query()->pending()->min('created_at'),
                'records' => Record::query()->pending()->min('created_at'),
                'tutorials' => TutorialChangeRequest::query()->pending()->min('created_at'),
            ];
        }

        // Approving the last item on a later page would leave that page empty.
        if ($queue !== null && $queue->isEmpty() && $queue->currentPage() > 1) {
            return redirect()->route('admin.panel', ['tab' => $tab, 'page' => max(1, $queue->lastPage())]);
        }

        return view('admin.panel', $data);
    }

    /** Back to the queue the decision was made from, on the same page. */
    private function backTo(string $tab): string
    {
        $previous = url()->previous();

        if (str_starts_with($previous, route('admin.panel')) && str_contains($previous, 'tab='.$tab)) {
            return $previous;
        }

        return route('admin.panel', ['tab' => $tab]);
    }

    // Leaderboard records (Table 3.4)

    /** Put a record on the board. */
    public function approveRecord(Request $request, Record $record): RedirectResponse
    {
        abort_unless($record->isPending(), 409, 'That record has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $record->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return redirect()
            ->to($this->backTo('records'))
            ->with('status', $record->catches_label.' of '.$record->trick.' is now on the leaderboard.');
    }

    /** Keep a record off the board. */
    public function rejectRecord(Request $request, Record $record): RedirectResponse
    {
        abort_unless($record->isPending(), 409, 'That record has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Please say why this record is not being accepted.',
        ]);

        $record->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'],
        ]);

        return redirect()
            ->to($this->backTo('records'))
            ->with('status', 'That record has not been accepted, and the reason has been recorded.');
    }

    // Diabololist submissions (FR29/FR30)

    /** Publish a profile to the directory. */
    public function approveProfile(Request $request, DiaboloProfile $profile): RedirectResponse
    {
        abort_unless($profile->isPending(), 409, 'That profile has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $profile->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return redirect()
            ->to($this->backTo('profiles'))
            ->with('status', $profile->display_name.' is now listed in the Diabololist directory.');
    }

    /** Reject a profile and tell the member why. */
    public function rejectProfile(Request $request, DiaboloProfile $profile): RedirectResponse
    {
        abort_unless($profile->isPending(), 409, 'That profile has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Please tell the member why this profile was declined.',
        ]);

        $profile->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'],
        ]);

        return redirect()
            ->to($this->backTo('profiles'))
            ->with('status', 'Profile declined.');
    }

    /** Grant tutor access after reviewing the evidence. */
    public function approveApplication(Request $request, TutorApplication 
    $application): RedirectResponse
    {
        abort_unless($application->isPending(), 409, 'That application has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        // The role change and the decision are saved together.
        DB::transaction(function () use ($application, $validated) {
            $applicant = $application->applicant;

            // An administrator's role is never downgraded by this flow.
            if ($applicant !== null && ! $applicant->isAdmin()) {
                $applicant->role = 'tutor';
                $applicant->save();
            }

            $application->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);
        });

        return redirect()->to($this->backTo('applications'))
        ->with('status', ($application->applicant?->name ?? 'The applicant').' is now a tutor.');
    }

    /** Decline an application, leaving the account as an ordinary user. */
    public function rejectApplication(Request $request, TutorApplication $application): RedirectResponse
    {
        abort_unless($application->isPending(), 409, 'That application has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Please tell the applicant why this was declined.',
        ]);

        $application->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'],
        ]);

        return redirect()
            ->to($this->backTo('applications'))
            ->with('status', 'Application declined.');
    }

    /** Approve a request and apply it to the library. */
    public function approve(Request $request, TutorialChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->isPending(), 409, 'That request has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        // The library change and the decision are saved together.
        DB::transaction(function () use ($changeRequest, $validated) {
            $this->apply($changeRequest);

            $changeRequest->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);
        });

        return redirect()
            ->to($this->backTo('tutorials'))
            ->with('status', 'Approved: '.$changeRequest->action_label.' "'.$changeRequest->subject_title.'".');
    }

    /** Reject a request, leaving the library untouched. */
    public function reject(Request $request, TutorialChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->isPending(), 409, 'That request has already been reviewed.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Please tell the tutor why this was rejected.',
        ]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'],
        ]);

        return redirect()
            ->to($this->backTo('tutorials'))
            ->with('status', 'Rejected: '.$changeRequest->action_label.' "'.$changeRequest->subject_title.'".');
    }

    /** Carry out what an approved request asked for. */
    private function apply(TutorialChangeRequest $changeRequest): void
    {
        $payload = $changeRequest->applicablePayload();

        match ($changeRequest->type) {
            'create' => $this->applyCreate($changeRequest, $payload),
            'update' => $this->applyUpdate($changeRequest, $payload),
            'delete' => $this->applyDelete($changeRequest),
            default => null,
        };
    }

    /** @param  array<string, mixed>  $payload */
    private function applyCreate(TutorialChangeRequest $changeRequest, array $payload): void
    {
        $tutorial = new Tutorial($payload);

        // The proposing tutor becomes the owner.
        $tutorial->submitted_by = $changeRequest->requested_by;

        // Credit the tutor, so the tutorial is listed under Global contributions (FR07).
        if (blank($tutorial->contributor_name)) {
            $tutorial->contributor_name = TutorProfile::where('user_id', $changeRequest->requested_by)->value('display_name')
                ?? User::whereKey($changeRequest->requested_by)->value('name');
        }

        $this->enricher->enrich($tutorial);

        $tutorial->save();

        // Point the request at what it produced, so the history links up.
        $changeRequest->tutorial_id = $tutorial->id;
    }

    /** @param  array<string, mixed>  $payload */
    private function applyUpdate(TutorialChangeRequest $changeRequest, array $payload): void
    {
        $tutorial = $changeRequest->tutorial;

        // The tutorial may have been deleted while the request waited.
        if ($tutorial === null) {
            return;
        }

        $tutorial->fill($payload);

        $this->enricher->enrich($tutorial);

        $tutorial->save();
    }

    private function applyDelete(TutorialChangeRequest $changeRequest): void
    {
        $changeRequest->tutorial?->delete();
    }
}
