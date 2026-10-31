<?php

namespace App\Http\Controllers;

use App\Http\Requests\TutorialRequest;
use App\Models\Tutorial;
use App\Support\TutorialEnricher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Tutorial Hub: browse, search, watch and manage tutorials (FR06/FR07). */
class TutorialController extends Controller
{
    /** Show the Tutorial Hub. */
    public function index(Request $request): View
    {
        $level = $request->query('level', 'all');
        $search = $request->query('q');

        $featured = Tutorial::query()
            ->featured()
            ->level($level)
            ->search($search)
            ->latest()
            ->get();

        $contributions = Tutorial::query()
            ->contributions()
            ->level($level)
            ->search($search)
            ->orderByDesc('views')
            ->get();

        $allTutorials = Tutorial::query()
            ->search($search)
            ->latest()
            ->get();

        return view('tutorials.index', [
            'featured' => $featured,
            'contributions' => $contributions,
            'allTutorials' => $allTutorials,
            'activeLevel' => $level,
            'search' => $search,
            'skillLevels' => Tutorial::SKILL_LEVELS,
            'totalCount' => $featured->count() + $contributions->count(),
        ]);
    }

    /** Show the form used to add a new tutorial entry. */
    public function create(): View
    {
        return view('tutorials.create', [
            'skillLevels' => Tutorial::SKILL_LEVELS,
        ]);
    }

    /** Persist a newly submitted tutorial entry. */
    public function store(TutorialRequest $request, TutorialEnricher $enricher): RedirectResponse
    {
        $tutorial = new Tutorial($request->validated());

        // Record who added it, so a tutor can later request changes.
        $tutorial->submitted_by = Auth::id();

        $enricher->enrich($tutorial);

        $tutorial->save();

        return redirect()
            ->route('tutorials.show', $tutorial)
            ->with('status', 'Tutorial "'.$tutorial->title.'" was added.');
    }

    /** Display a single tutorial on its watch page and record the view. */
    public function show(Tutorial $tutorial): View
    {
        $tutorial->recordView();

        $related = Tutorial::query()
            ->where('skill_level', $tutorial->skill_level)
            ->whereKeyNot($tutorial->getKey())
            ->latest()
            ->take(3)
            ->get();

        return view('tutorials.show', [
            'tutorial' => $tutorial,
            'related' => $related,
        ]);
    }

    /** Show the form used to edit an existing tutorial entry. */
    public function edit(Tutorial $tutorial): View
    {
        return view('tutorials.edit', [
            'tutorial' => $tutorial,
            'skillLevels' => Tutorial::SKILL_LEVELS,
        ]);
    }

    /** Persist changes made to an existing tutorial entry. */
    public function update(TutorialRequest $request, Tutorial $tutorial, TutorialEnricher $enricher): RedirectResponse
    {
        $tutorial->fill($request->validated());

        $enricher->enrich($tutorial);

        $tutorial->save();

        return redirect()
            ->route('tutorials.show', $tutorial)
            ->with('status', 'Tutorial "'.$tutorial->title.'" was updated.');
    }

    /** Remove a tutorial entry from the library. */
    public function destroy(Tutorial $tutorial): RedirectResponse
    {
        $title = $tutorial->title;

        $tutorial->delete();

        return redirect()
            ->route('tutorials.index')
            ->with('status', 'Tutorial "'.$title.'" was removed.');
    }
}
