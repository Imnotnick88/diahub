<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PracticePlan;
use App\Models\Record;
use App\Models\Tutorial;
use App\Models\TutorApplication;
use App\Models\TutorialChangeRequest;
use App\Models\User;
use App\Support\RolePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** The two front doors of DiaHub. */
class HomeController extends Controller
{
    /**
     * Module registry shared by the landing page and the dashboard roadmap.
     *
     * @var list<array{index:string, group:string, name:string, blurb:string, icon:string, route:?string, admin:bool}>
     */
    public const MODULES = [
        [
            'index' => '01',
            'group' => 'Overview',
            'name' => 'Dashboard',
            'blurb' => 'A single pane showing what is in the library and what needs attention.',
            'icon' => 'dashboard',
            'route' => 'home',
            'admin' => false,
        ],
        [
            'index' => '02',
            'group' => 'Learn',
            'name' => 'Tutorial Hub',
            'blurb' => 'Structured video learning organised by skill level, from first cavalettis to advanced suicides.',
            'icon' => 'learn',
            'route' => 'tutorials.index',
            'admin' => false,
        ],
        [
            'index' => '03',
            'group' => 'Ask',
            'name' => 'AI Chatbot',
            'blurb' => 'A Gemini-powered diabolo expert, answering technique and equipment questions in real time.',
            'icon' => 'ai',
            'route' => 'chat.index',
            'admin' => false,
        ],
        [
            'index' => '04',
            'group' => 'Book',
            'name' => 'Tutor Scheduling',
            'blurb' => 'Browse tutor availability and book online or in-person sessions in a couple of taps.',
            'icon' => 'book',
            'route' => 'tutors.index',
            'admin' => false,
        ],
        [
            'index' => '05',
            'group' => 'Visualise',
            'name' => 'Siteswap Simulator',
            'blurb' => 'Type a siteswap notation and watch the exact pattern animate before you learn it.',
            'icon' => 'swap',
            'route' => 'simulator.index',
            'admin' => false,
        ],
        [
            'index' => '06',
            'group' => 'Customise',
            'name' => '3D Configurator',
            'blurb' => 'Build a diabolo across four brands, then let AI recommend a colourway that suits your style.',
            'icon' => 'build',
            'route' => 'configurator.index',
            'admin' => false,
        ],
        [
            'index' => '07',
            'group' => 'Discover',
            'name' => 'Diabololist',
            'blurb' => 'A searchable directory of players, so organisers can find and book performers directly.',
            'icon' => 'players',
            'route' => 'diabololist.index',
            'admin' => false,
        ],
        [
            'index' => '08',
            'group' => 'Compete',
            'name' => 'Community Records',
            'blurb' => 'Log personal catch counts and climb a leaderboard shared with the whole community.',
            'icon' => 'record',
            'route' => 'records.index',
            'admin' => false,
        ],
        [
            'index' => '—',
            'group' => 'Manage',
            'name' => 'Admin Panel',
            'blurb' => 'Review tutor applications, moderate change requests and keep the library up to date.',
            'icon' => 'admin',
            'route' => 'admin.panel',
            'admin' => true,
        ],
    ];

    /** The public landing page. */
    public function landing(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('home.landing', [
            'modules' => self::MODULES,
            'tutorialCount' => Tutorial::count(),
            'moduleCount' => count(self::MODULES) - 1, // The admin panel is not a member-facing module.
            'roleCount' => count(User::ROLES),
        ]);
    }

    /** The signed-in dashboard. */
    public function dashboard(): View
    {
        $user = Auth::user();

        // Which interface to draw.
        $viewRole = $user->displayRole();

        $recent = Tutorial::query()
            ->latest()
            ->take(6)
            ->get();

        // Views only grow as tutorials are opened, so zero is normal.
        $mostWatched = Tutorial::query()
            ->where('views', '>', 0)
            ->orderByDesc('views')
            ->take(5)
            ->get();

        // The newest saved Personal Practice Plan, followed on the dashboard.
        $myPlan = $viewRole === 'admin'
            ? null
            : PracticePlan::query()->ownedBy($user)->newestFirst()->first();

        return view('home.dashboard', [
            'user' => $user,
            'viewRole' => $viewRole,
            'previewing' => $user->previewing(),
            'previewableRoles' => RolePreview::PREVIEWABLE_ROLES,
            'canPreview' => RolePreview::isOfferedTo($user),
            'greeting' => $this->greeting(),
            'statistics' => $this->statisticsFor($user, $viewRole),
            'levelCounts' => $this->levelCounts(),
            'recent' => $recent,
            'mostWatched' => $mostWatched,
            'modules' => self::MODULES,
            'plannedModules' => array_values(array_filter(
                self::MODULES,
                static fn (array $module): bool => $module['route'] === null
            )),
            'reviewQueue' => $viewRole === 'admin' ? $this->adminQueue() : null,
            'myRequests' => $viewRole === 'tutor' ? $this->tutorRequests($user) : null,
            'myApplication' => $viewRole === 'user' ? $this->latestApplicationFor($user) : null,
            // The member's records with leaderboard rank, and their next lesson.
            'myRecords' => $viewRole === 'admin' ? null : $this->recordsWithRankFor($user),
            'pendingRecordCount' => Record::query()->where('user_id', $user->id)->pending()->count(),
            'nextBooking' => $viewRole === 'admin' ? null : $this->nextBookingFor($user),
            // The newest saved Personal Practice Plan, followed from here.
            'myPlan' => $myPlan,
            'myPlanTutorials' => $myPlan?->tutorials() ?? collect(),
        ]);
    }

    /**
     * Best approved record per trick, with leaderboard rank.
     *
     * @return \Illuminate\Support\Collection<int, array{trick:string, catches:int, rank:int, of:int}>
     */
    private function recordsWithRankFor(User $user): \Illuminate\Support\Collection
    {
        $keys = Record::query()
            ->approved()
            ->where('user_id', $user->id)
            ->distinct()
            ->pluck('trick_key');

        return $keys->map(function (string $key) use ($user) {
            $board = Record::query()
                ->approved()
                ->where('trick_key', $key)
                ->ranked()
                ->get()
                ->unique('user_id')
                ->values();

            $place = $board->search(fn (Record $r) => $r->user_id === $user->id);
            $mine = $board[$place];

            return [
                'trick' => $mine->trick,
                'catches' => $mine->catches,
                'rank' => $place + 1,
                'of' => $board->count(),
            ];
        })
            ->sortBy('rank')
            ->values()
            ->take(5);
    }

    /** The person's next upcoming lesson, as a student or as the tutor. */
    private function nextBookingFor(User $user): ?Booking
    {
        return Booking::query()
            ->live()
            ->where(fn ($q) => $q->where('student_id', $user->id)->orWhere('tutor_id', $user->id))
            ->whereHas('availability', fn ($q) => $q->where('starts_at', '>=', now()))
            ->with(['availability', 'student', 'tutor'])
            ->get()
            ->sortBy(fn (Booking $b) => $b->availability->starts_at)
            ->first();
    }

    // Dashboard data

    /** A greeting appropriate to the time of day on the server. */
    private function greeting(): string
    {
        $hour = (int) now()->format('G');

        return match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    /**
     * Tutorial count per skill level, including zeros.
     *
     * @return array<string, int>
     */
    private function levelCounts(): array
    {
        $counts = Tutorial::query()
            ->selectRaw('skill_level, COUNT(*) as total')
            ->groupBy('skill_level')
            ->pluck('total', 'skill_level')
            ->all();

        $result = [];

        foreach (Tutorial::SKILL_LEVELS as $level) {
            $result[$level] = (int) ($counts[$level] ?? 0);
        }

        return $result;
    }

    /**
     * The four headline figures for this account.
     *
     * @return list<array{label:string, value:int|string, caption:string, href:?string}>
     */
    private function statisticsFor(User $user, string $viewRole): array
    {
        $tutorialCount = Tutorial::count();

        if ($viewRole === 'admin') {
            $pendingApplications = TutorApplication::query()->pending()->count();
            $pendingRequests = TutorialChangeRequest::query()->pending()->count();

            return [
                [
                    'label' => 'Tutor applications',
                    'value' => $pendingApplications,
                    'caption' => $pendingApplications === 1 ? 'awaiting review' : 'awaiting review',
                    'href' => route('admin.panel', ['tab' => 'applications']),
                ],
                [
                    'label' => 'Change requests',
                    'value' => $pendingRequests,
                    'caption' => 'awaiting review',
                    'href' => route('admin.panel', ['tab' => 'tutorials']),
                ],
                [
                    'label' => 'Tutorials in library',
                    'value' => $tutorialCount,
                    'caption' => 'across all skill levels',
                    'href' => route('tutorials.index'),
                ],
                [
                    'label' => 'Registered accounts',
                    'value' => User::count(),
                    'caption' => User::query()->where('role', 'tutor')->count().' verified tutors',
                    'href' => null,
                ],
            ];
        }

        if ($viewRole === 'tutor') {
            $mine = Tutorial::query()->where('submitted_by', $user->id)->count();
            $pending = TutorialChangeRequest::query()
                ->where('requested_by', $user->id)
                ->pending()
                ->count();
            $approved = TutorialChangeRequest::query()
                ->where('requested_by', $user->id)
                ->where('status', 'approved')
                ->count();

            return [
                [
                    'label' => 'Your tutorials',
                    'value' => $mine,
                    'caption' => 'live in the library',
                    'href' => route('tutorials.index'),
                ],
                [
                    'label' => 'Awaiting review',
                    'value' => $pending,
                    'caption' => 'requests with an administrator',
                    'href' => route('requests.index'),
                ],
                [
                    'label' => 'Approved',
                    'value' => $approved,
                    'caption' => 'requests accepted so far',
                    'href' => route('requests.index'),
                ],
                [
                    'label' => 'Tutorials in library',
                    'value' => $tutorialCount,
                    'caption' => 'across all skill levels',
                    'href' => route('tutorials.index'),
                ],
            ];
        }

        $levels = $this->levelCounts();

        return [
            [
                'label' => 'Tutorials in library',
                'value' => $tutorialCount,
                'caption' => 'free to watch',
                'href' => route('tutorials.index'),
            ],
            [
                'label' => 'Beginner',
                'value' => $levels['beginner'],
                'caption' => 'start here',
                'href' => route('tutorials.index', ['level' => 'beginner']),
            ],
            [
                'label' => 'Intermediate',
                'value' => $levels['intermediate'],
                'caption' => 'vertical axis and beyond',
                'href' => route('tutorials.index', ['level' => 'intermediate']),
            ],
            [
                'label' => 'Advanced',
                'value' => $levels['advanced'],
                'caption' => 'two and three diabolos',
                'href' => route('tutorials.index', ['level' => 'advanced']),
            ],
        ];
    }

    /**
     * Items waiting for an admin, oldest first.
     *
     * @return array{applications:\Illuminate\Support\Collection, requests:\Illuminate\Support\Collection}
     */
    private function adminQueue(): array
    {
        return [
            'applications' => TutorApplication::query()
                ->with('applicant')
                ->pending()
                ->oldest()
                ->take(3)
                ->get(),
            'requests' => TutorialChangeRequest::query()
                ->with(['tutorial', 'requester'])
                ->pending()
                ->oldest()
                ->take(3)
                ->get(),
        ];
    }

    /** A tutor's own recent requests, whatever their outcome. */
    private function tutorRequests(User $user): \Illuminate\Support\Collection
    {
        return TutorialChangeRequest::query()
            ->with('tutorial')
            ->where('requested_by', $user->id)
            ->latest()
            ->take(4)
            ->get();
    }

    /** The account's tutor application, if any. */
    private function latestApplicationFor(User $user): ?TutorApplication
    {
        return TutorApplication::query()
            ->where('user_id', $user->id)
            ->latest()
            ->first();
    }
}
