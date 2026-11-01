<?php

namespace App\Http\Controllers;

use App\Support\Siteswap\PatternLibrary;
use App\Support\Siteswap\SiteswapException;
use App\Support\Siteswap\SiteswapPattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Siteswap Simulator module (FR08, FR09). */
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
        ]);
    }
}
