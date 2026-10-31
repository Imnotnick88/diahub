<?php

namespace App\Http\Controllers;

use App\Models\TutorApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The applicant side of tutor verification. */
class TutorApplicationController extends Controller
{
    /** Evidence files live on the private disk, outside the web root. */
    private const DISK = 'local';
    private const FOLDER = 'tutor-evidence';

    /** Show the application form, or the status of an existing one. */
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->isTutor() || $user->isAdmin()) {
            return redirect()
                ->route('tutorials.index')
                ->with('status', 'Your account already has tutor access.');
        }

        $existing = TutorApplication::query()
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        // Only one pending application at a time; a rejected one may be replaced.
        if ($existing?->isPending()) {
            return redirect()->route('tutor-application.show');
        }

        return view('tutor-applications.create', [
            'previous' => $existing,
        ]);
    }

    /** Record an application for review. */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        abort_if($user->isTutor() || $user->isAdmin(), 403, 'Your account already has tutor access.');

        abort_if(
            TutorApplication::query()->where('user_id', $user->id)->pending()->exists(),
            409,
            'You already have an application awaiting review.'
        );

        $validated = $request->validate([
            'organisation' => ['nullable', 'string', 'max:150'],
            'statement' => ['required', 'string', 'min:40', 'max:1500'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'statement.required' => 'Please describe your diabolo teaching experience.',
            'statement.min' => 'Please give a little more detail, at least 40 characters.',
            'evidence.required' => 'Please attach a certificate or other evidence.',
            'evidence.mimes' => 'Evidence must be a PDF, JPG or PNG file.',
            'evidence.max' => 'The file must be 5 MB or smaller.',
        ]);

        $file = $request->file('evidence');

        // store() picks a random file name.
        $path = $file->store(self::FOLDER, self::DISK);

        TutorApplication::create([
            'user_id' => $user->id,
            'status' => 'pending',
            'evidence_path' => $path,
            'evidence_name' => $file->getClientOriginalName(),
            'evidence_mime' => $file->getClientMimeType(),
            'evidence_size' => $file->getSize(),
            'organisation' => $validated['organisation'] ?? null,
            'statement' => $validated['statement'],
        ]);

        return redirect()
            ->route('tutor-application.show')
            ->with('status', 'Your application has been sent for review.');
    }

    /** The applicant's own application and its outcome. */
    public function show(): View|RedirectResponse
    {
        $application = TutorApplication::query()
            ->with('reviewer')
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        if ($application === null) {
            return redirect()->route('tutor-application.create');
        }

        return view('tutor-applications.show', [
            'application' => $application,
        ]);
    }

    /** Stream an evidence file to someone entitled to see it. */
    public function evidence(TutorApplication $application): StreamedResponse
    {
        abort_unless($application->isVisibleTo(Auth::user()), 403);

        abort_unless(
            Storage::disk(self::DISK)->exists($application->evidence_path),
            404,
            'That file is no longer stored.'
        );

        return Storage::disk(self::DISK)->download(
            $application->evidence_path,
            $application->evidence_name
        );
    }
}
