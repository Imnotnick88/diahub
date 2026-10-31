<?php

namespace App\Http\Controllers;

use App\Http\Requests\TutorialRequest;
use App\Models\Tutorial;
use App\Models\TutorialChangeRequest;
use App\Support\TutorialEnricher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** The tutor side of the moderation workflow (FR29/FR30). */
class TutorialChangeRequestController extends Controller
{
    public function __construct(private readonly TutorialEnricher $enricher)
    {
    }

    /** The tutor's own requests, newest first. */
    public function index(): View
    {
        $requests = TutorialChangeRequest::query()
            ->with(['tutorial', 'reviewer'])
            ->where('requested_by', Auth::id())
            ->latest()
            ->get();

        return view('requests.index', [
            'requests' => $requests,
            'pendingCount' => $requests->where('status', 'pending')->count(),
        ]);
    }

    /** Form for proposing a brand new tutorial. */
    public function create(): View
    {
        return view('requests.create', [
            'skillLevels' => Tutorial::SKILL_LEVELS,
        ]);
    }

    /** Record a request to add a tutorial. */
    public function store(TutorialRequest $request): RedirectResponse
    {
        $changeRequest = TutorialChangeRequest::create([
            'type' => 'create',
            'requested_by' => Auth::id(),
            'payload' => $this->payloadFrom($request),
            'reason' => $request->input('reason'),
            'status' => 'pending',
        ]);

        return redirect()
            ->route('requests.index')
            ->with('status', 'Your request to add "'.$changeRequest->subject_title.'" has been sent for review.');
    }

    /** Form for proposing changes to one of the tutor's own tutorials. */
    public function edit(Tutorial $tutorial): View
    {
        $this->authoriseOwnership($tutorial);

        return view('requests.edit', [
            'tutorial' => $tutorial,
            'skillLevels' => Tutorial::SKILL_LEVELS,
        ]);
    }

    /** Record a request to change a tutorial. */
    public function update(TutorialRequest $request, Tutorial $tutorial): RedirectResponse
    {
        $this->authoriseOwnership($tutorial);

        TutorialChangeRequest::create([
            'type' => 'update',
            'tutorial_id' => $tutorial->id,
            'requested_by' => Auth::id(),
            'payload' => $this->payloadFrom($request),
            'reason' => $request->input('reason'),
            'status' => 'pending',
        ]);

        return redirect()
            ->route('requests.index')
            ->with('status', 'Your changes to "'.$tutorial->title.'" have been sent for review.');
    }

    /** Record a request to remove a tutorial. */
    public function destroy(Request $request, Tutorial $tutorial): RedirectResponse
    {
        $this->authoriseOwnership($tutorial);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Please say why this tutorial should be removed.',
        ]);

        TutorialChangeRequest::create([
            'type' => 'delete',
            'tutorial_id' => $tutorial->id,
            'requested_by' => Auth::id(),
            // Keep the title so the history still reads once the tutorial is deleted.
            'payload' => ['title' => $tutorial->title],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()
            ->route('requests.index')
            ->with('status', 'Your request to remove "'.$tutorial->title.'" has been sent for review.');
    }

    /** Withdraw a request that has not been reviewed yet. */
    public function withdraw(TutorialChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->requested_by === Auth::id(), 403);
        abort_unless($changeRequest->isPending(), 403, 'That request has already been reviewed.');

        $changeRequest->delete();

        return redirect()
            ->route('requests.index')
            ->with('status', 'Request withdrawn.');
    }

    /** A tutor may only touch their own submissions. */
    private function authoriseOwnership(Tutorial $tutorial): void
    {
        abort_unless(
            $tutorial->isOwnedBy(Auth::user()),
            403,
            'You may only request changes to tutorials you submitted yourself.'
        );
    }

    /**
     * Keep only the fields a tutor is allowed to propose.
     *
     * @return array<string, mixed>
     */
    private function payloadFrom(TutorialRequest $request): array
    {
        $payload = array_intersect_key(
            $request->validated(),
            array_flip(TutorialChangeRequest::EDITABLE_FIELDS)
        );

        // Look the video up now so the reviewer sees its title.
        return $this->enricher->enrichPayload($payload);
    }
}
