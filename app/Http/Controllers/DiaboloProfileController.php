<?php

namespace App\Http\Controllers;

use App\Http\Requests\DiaboloProfileRequest;
use App\Models\DiaboloProfile;
use App\Models\User;
use App\Support\ProfilePhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The Diabololist module (FR23 to FR26). */
class DiaboloProfileController extends Controller
{
    public function __construct(private readonly ProfilePhotoStorage $photos)
    {
    }

    /** The directory (FR25), with the skill level and location filters FR26 calls for. */
    public function index(Request $request): View
    {
        $level = $request->query('level', 'all');
        $location = $request->query('location', 'all');
        $search = $request->query('q');

        $profiles = DiaboloProfile::query()
            ->approved()
            ->level($level)
            ->location($location)
            ->search($search)
            ->orderByDesc('available_for_events')
            ->orderBy('display_name')
            ->get();

        return view('diabolo-profiles.index', [
            'profiles' => $profiles,
            'activeLevel' => $level,
            'activeLocation' => $location,
            'search' => $search,
            'skillLevels' => DiaboloProfile::SKILL_LEVELS,
            'locations' => $this->availableLocations(),
            'publishedCount' => DiaboloProfile::query()->approved()->count(),
            'myProfile' => $this->profileOf(Auth::user()),
        ]);
    }

    /** One performer's full listing. */
    public function show(DiaboloProfile $profile): View
    {
        abort_unless($profile->isVisibleTo(Auth::user()), 404);

        $profile->load(['owner', 'reviewer']);

        // Other performers in the same place.
        $nearby = DiaboloProfile::query()
            ->approved()
            ->where('location', $profile->location)
            ->whereKeyNot($profile->getKey())
            ->orderBy('display_name')
            ->take(4)
            ->get();

        return view('diabolo-profiles.show', [
            'profile' => $profile,
            'nearby' => $nearby,
            'showContact' => $profile->contactVisibleTo(Auth::user()),
            'canEdit' => $profile->isEditableBy(Auth::user()),
        ]);
    }

    /** The form for a first profile (FR23). */
    public function create(): View|RedirectResponse
    {
        $existing = $this->profileOf(Auth::user());

        // One profile per account; it is edited, not replaced.
        if ($existing !== null) {
            return redirect()
                ->route('diabololist.edit', $existing)
                ->with('status', 'You already have a profile. Here it is.');
        }

        return view('diabolo-profiles.create', [
            'skillLevels' => DiaboloProfile::SKILL_LEVELS,
            'accept' => ProfilePhotoStorage::acceptAttribute(),
            'needsReview' => ! Auth::user()->isAdmin(),
        ]);
    }

    /** Record a new profile for review. */
    public function store(DiaboloProfileRequest $request): RedirectResponse
    {
        $user = Auth::user();

        abort_if(
            DiaboloProfile::query()->where('user_id', $user->id)->exists(),
            409,
            'This account already has a Diabololist profile.'
        );

        $file = $request->file('photo');

        $profile = new DiaboloProfile($request->safe()->only(DiaboloProfile::EDITABLE_FIELDS));
        $profile->user_id = $user->id;
        $profile->photo_path = $this->photos->store($file);
        $profile->photo_name = $file->getClientOriginalName();
        $this->recordReviewState($profile, $user);
        $profile->save();

        return redirect()
            ->route('diabololist.show', $profile)
            ->with('status', $profile->isApproved()
                ? 'Your profile is published in the directory.'
                : 'Your profile has been sent for review. It appears in the directory once an administrator approves it.');
    }

    /** The form for changing an existing profile. */
    public function edit(DiaboloProfile $profile): View
    {
        abort_unless($profile->isEditableBy(Auth::user()), 403);

        return view('diabolo-profiles.edit', [
            'profile' => $profile,
            'skillLevels' => DiaboloProfile::SKILL_LEVELS,
            'accept' => ProfilePhotoStorage::acceptAttribute(),
            'needsReview' => ! Auth::user()->isAdmin(),
        ]);
    }

    /** Save a change. */
    public function update(DiaboloProfileRequest $request, DiaboloProfile $profile): RedirectResponse
    {
        abort_unless($profile->isEditableBy(Auth::user()), 403);

        $file = $request->file('photo');
        $previousPhoto = $profile->getAttribute('photo_path');

        $editor = Auth::user();

        DB::transaction(function () use ($request, $profile, $file, $editor) {
            $profile->fill($request->safe()->only(DiaboloProfile::EDITABLE_FIELDS));

            if ($file !== null) {
                $profile->photo_path = $this->photos->store($file);
                $profile->photo_name = $file->getClientOriginalName();
            }

            $this->recordReviewState($profile, $editor);

            $profile->save();
        });

        // Delete the old file only after the new record is saved.
        if ($file !== null && $previousPhoto !== $profile->getAttribute('photo_path')) {
            $this->photos->delete($previousPhoto);
        }

        return redirect()
            ->route('diabololist.show', $profile)
            ->with('status', $profile->isApproved()
                ? 'Profile updated and published.'
                : 'Your profile has been updated and sent back for review.');
    }

    /** Withdraw a profile from the directory altogether. */
    public function destroy(DiaboloProfile $profile): RedirectResponse
    {
        abort_unless($profile->isEditableBy(Auth::user()), 403);

        $photo = $profile->getAttribute('photo_path');
        $name = $profile->display_name;

        $profile->delete();
        $this->photos->delete($photo);

        return redirect()
            ->route('diabololist.index')
            ->with('status', 'The profile for '.$name.' has been removed.');
    }

    // Helpers

    /** Decide whether a profile is published straight away or queued. */
    private function recordReviewState(DiaboloProfile $profile, User $editor): void
    {
        if ($editor->isAdmin()) {
            $profile->status = 'approved';
            $profile->reviewed_by = $editor->id;
            $profile->reviewed_at = now();
            $profile->review_note = null;

            return;
        }

        $profile->status = 'pending';
        $profile->reviewed_by = null;
        $profile->reviewed_at = null;
        $profile->review_note = null;
    }

    /**
     * Locations offered in the filter, taken from published profiles.
     *
     * @return list<string>
     */
    private function availableLocations(): array
    {
        return DiaboloProfile::query()
            ->approved()
            ->whereNotNull('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location')
            ->all();
    }

    /** The signed-in member's own profile, whatever its status. */
    private function profileOf(?object $user): ?DiaboloProfile
    {
        if ($user === null) {
            return null;
        }

        return DiaboloProfile::query()->where('user_id', $user->id)->first();
    }
}
