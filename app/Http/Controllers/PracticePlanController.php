<?php

namespace App\Http\Controllers;

use App\Models\PracticePlan;
use App\Models\Tutorial;
use App\Services\PracticePlanException;
use App\Services\PracticePlanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The Personal Practice Plan, inside the Tutorial Hub. The AI builds a four-week
 * plan from the library's own tutorials, the person may save it, and the saved plan
 * is followed on the dashboard.
 */
class PracticePlanController extends Controller
{
    /** Where an unsaved plan is kept between building it and saving it. */
    public const DRAFT_KEY = 'diahub.practice_plan_draft';

    /** The planner, the unsaved plan if there is one, and the person's saved plans. */
    public function index(Request $request): View
    {
        $draft = $request->session()->get(self::DRAFT_KEY);

        return view('practice-plans.index', [
            'draft' => $draft,
            'draftTutorials' => $draft ? self::tutorialsFor($draft['weeks']) : collect(),
            'plans' => PracticePlan::query()->ownedBy($request->user())->newestFirst()->get(),
            'levels' => Tutorial::SKILL_LEVELS,
            'tutorialCount' => Tutorial::count(),
        ]);
    }

    /** Build a plan and show it, without saving it yet. */
    public function generate(Request $request, PracticePlanner $planner): RedirectResponse
    {
        $validated = $request->validate([
            'level' => ['required', Rule::in(Tutorial::SKILL_LEVELS)],
            'goal' => ['required', 'string', 'min:3', 'max:'.PracticePlanner::GOAL_LIMIT],
            // Hours a week, as a number: 30 minutes up to 12 hours a day, every day.
            'hours_per_week' => ['required', 'numeric', 'min:'.PracticePlanner::MIN_HOURS, 'max:'.PracticePlanner::MAX_HOURS],
        ], [
            'level.required' => 'Please choose your current level.',
            'level.in' => 'Please choose one of the levels offered.',
            'goal.required' => 'Please describe your goal, for example "learn 2 diabolos".',
            'goal.min' => 'Please describe your goal in a little more detail, for example "learn 2 diabolos".',
            'goal.max' => 'Please keep the goal to '.PracticePlanner::GOAL_LIMIT.' characters or fewer.',
            'hours_per_week.required' => 'Please enter how many hours you can practise each week.',
            'hours_per_week.numeric' => 'Please enter the practice time as a number of hours, for example 3 or 1.5.',
            'hours_per_week.min' => 'Please enter at least '.PracticePlanner::MIN_HOURS.' hours (30 minutes) a week.',
            'hours_per_week.max' => 'Please enter no more than '.PracticePlanner::MAX_HOURS.' hours a week. That is already 12 hours a day, every day.',
        ]);

        try {
            $draft = $planner->build(
                $validated['level'],
                $validated['goal'],
                PracticePlanner::hoursToMinutes((float) $validated['hours_per_week'])
            );
        } catch (PracticePlanException $e) {
            return back()->withInput()->withErrors(['goal' => $e->userMessage()]);
        }

        $request->session()->put(self::DRAFT_KEY, $draft);

        return redirect()->to(route('tutorials.plans.index').'#draft');
    }

    /** Save the plan that was just built. */
    public function store(Request $request): RedirectResponse
    {
        $draft = $request->session()->get(self::DRAFT_KEY);

        if (! is_array($draft)) {
            return redirect()
                ->route('tutorials.plans.index')
                ->with('status', 'There is no plan waiting to be saved. Please build one first.');
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
        ]);

        $plan = new PracticePlan([
            'title' => filled($validated['title'] ?? null) ? trim($validated['title']) : $draft['title'],
            'level' => $draft['level'],
            'goal' => $draft['goal'],
            'minutes_per_week' => $draft['minutes_per_week'],
            'summary' => $draft['summary'],
            'weeks' => $draft['weeks'],
            'completed' => [],
            'source' => $draft['source'],
            'model' => mb_substr((string) $draft['model'], 0, 60),
        ]);
        $plan->user_id = $request->user()->id;
        $plan->save();

        $request->session()->forget(self::DRAFT_KEY);

        return redirect()
            ->route('tutorials.plans.show', $plan)
            ->with('status', '"'.$plan->title.'" has been saved. Tick each session off as you go, and your progress appears on the dashboard.');
    }

    /** Throw away the plan that was just built. */
    public function discard(Request $request): RedirectResponse
    {
        $request->session()->forget(self::DRAFT_KEY);

        return redirect()->route('tutorials.plans.index');
    }

    /** One saved plan, with its sessions to tick off. */
    public function show(PracticePlan $plan): View
    {
        abort_unless($plan->isOwnedBy(Auth::user()), 403);

        return view('practice-plans.show', [
            'plan' => $plan,
            'tutorials' => $plan->tutorials(),
        ]);
    }

    /** Tick a session off, or untick it. */
    public function toggle(Request $request, PracticePlan $plan): RedirectResponse|JsonResponse
    {
        abort_unless($plan->isOwnedBy($request->user()), 403);

        $validated = $request->validate([
            'session' => ['required', 'string', 'max:10'],
        ]);

        abort_unless($plan->hasSession($validated['session']), 404);

        $done = $plan->toggle($validated['session']);
        $plan->save();

        if ($request->expectsJson()) {
            return response()->json([
                'done' => $done,
                'done_count' => $plan->doneCount(),
                'total' => $plan->totalSessions(),
                'percent' => $plan->progressPercent(),
                'finished' => $plan->isFinished(),
            ]);
        }

        return redirect()->to(route('tutorials.plans.show', $plan).'#'.$validated['session']);
    }

    public function destroy(PracticePlan $plan): RedirectResponse
    {
        abort_unless($plan->isOwnedBy(Auth::user()), 403);

        $title = $plan->title;
        $plan->delete();

        return redirect()
            ->route('tutorials.plans.index')
            ->with('status', '"'.$title.'" has been deleted.');
    }

    /**
     * The library tutorials a plan links to, by id. A tutorial removed since the plan
     * was built is simply missing, and the page says so.
     *
     * @param  list<array{sessions:list<array{tutorial_id:int}>}>  $weeks
     * @return \Illuminate\Support\Collection<int, Tutorial>
     */
    private static function tutorialsFor(array $weeks): \Illuminate\Support\Collection
    {
        $ids = [];
        foreach ($weeks as $week) {
            foreach ($week['sessions'] as $session) {
                $ids[] = (int) $session['tutorial_id'];
            }
        }

        return Tutorial::query()->whereKey(array_unique($ids))->get()->keyBy('id');
    }
}
