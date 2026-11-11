<?php

namespace App\Http\Controllers;

use App\Services\PatternCoach;
use App\Support\Siteswap\PatternLibrary;
use App\Support\Siteswap\SiteswapException;
use App\Support\Siteswap\SiteswapPattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Siteswap Simulator module (FR08, FR09), with the AI Pattern Coach. */
class SimulatorController extends Controller
{
    /** The simulator, showing whichever pattern was asked for. */
    public function index(Request $request): View|JsonResponse
    {
        $requested = trim((string) $request->query('pattern', PatternLibrary::default()));

        $pattern = null;
        $problem = null;

        try {
            // read(), not parse(), so an invalid pattern still animates and its crash can
            // be seen.
            $pattern = SiteswapPattern::read($requested);
        } catch (SiteswapException $e) {
            $problem = $e->getMessage();
        }

        // Full-screen mode asks for a new pattern without leaving the page.
        if ($request->expectsJson()) {
            return response()->json([
                'input' => $requested,
                'pattern' => $pattern?->toArray(),
                'summary' => $pattern?->describe(),
                'problem' => $problem,
                'faults' => array_column($pattern?->faults ?? [], 'message'),
            ]);
        }

        return view('simulator.index', [
            'input' => $requested,
            'pattern' => $pattern?->toArray(),
            'summary' => $pattern?->describe(),
            'landings' => $pattern?->landingBeats() ?? [],
            'problem' => $problem,
            'faults' => $pattern?->faults ?? [],
            'blame' => $pattern?->blame() ?? [],
            'characters' => $pattern === null ? [] : str_split($pattern->input),
            'presets' => PatternLibrary::all(),
            'coachExamples' => self::COACH_EXAMPLES,
        ]);
    }

    /** Ready-made questions shown under the Pattern Coach box. */
    private const COACH_EXAMPLES = [
        'A long pattern for 4 diabolos',
        'Explain this pattern',
        'Something easier than this',
        'Something harder than this',
    ];

    /**
     * Ask the AI Pattern Coach. Every pattern it returns has already passed
     * DiaHub's siteswap rules, so the page can load it straight into the animation.
     */
    public function coach(Request $request, PatternCoach $coach): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:300'],
            'current' => ['nullable', 'string', 'max:40'],
            // Patterns already shown, when "More patterns" is pressed.
            'exclude' => ['nullable', 'array', 'max:'.PatternCoach::MAX_SHOWN],
            'exclude.*' => ['string', 'max:40'],
        ], [
            'question.required' => 'Please type what you would like the Pattern Coach to do.',
            'question.min' => 'Please type a little more, for example "a long pattern for 4 diabolos".',
            'question.max' => 'Please keep the request to 300 characters or fewer.',
        ]);

        $answer = $coach->ask(
            trim($validated['question']),
            $validated['current'] ?? null,
            $validated['exclude'] ?? []
        );

        $answer['patterns'] = array_map(
            static fn (array $pattern): array => $pattern + [
                'url' => route('simulator.index', ['pattern' => $pattern['pattern']]),
            ],
            $answer['patterns']
        );

        return response()->json($answer);
    }
}
