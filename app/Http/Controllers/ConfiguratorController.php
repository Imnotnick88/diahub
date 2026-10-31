<?php

namespace App\Http\Controllers;

use App\Models\ConfiguratorSession;
use App\Services\ColourAdviser;
use App\Services\GeminiException;
use App\Support\Diabolo\BrandCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The 3D Diabolo Configurator and the AI Colour Customiser (FR17 to FR22). */
class ConfiguratorController extends Controller
{
    /** How many saved designs the side panel lists. */
    public const RECENT_LIMIT = 8;

    public function __construct(private readonly ColourAdviser $adviser)
    {
    }

    /** The configurator (FR20 to FR22). */
    public function index(Request $request): View
    {
        return $this->page($request, BrandCatalogue::read($request->query()));
    }

    /** A saved design, by its share token. */
    public function show(Request $request, ConfiguratorSession $design): View
    {
        return $this->page($request, $design->design(), $design);
    }

    // Saving (ERD: ConfiguratorSession)

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->designRules() + [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'ai_wanted' => ['nullable', 'string', 'max:200'],
            'ai_purpose' => ['nullable', Rule::in(ColourAdviser::PURPOSES)],
            'ai_reason' => ['nullable', 'string', 'max:'.ColourAdviser::REASON_LIMIT],
        ], $this->designMessages() + [
            'name.required' => 'Please give this design a name, so you can find it again.',
        ]);

        $design = new ConfiguratorSession($this->settleModel($validated));
        $design->user_id = $request->user()->id;
        $design->token = ConfiguratorSession::freshToken();
        $design->save();

        return redirect()
            ->route('configurator.show', $design)
            ->with('status', '"'.$design->name.'" has been saved. The address of this page is its link, '
                .'so you can send it to somebody or put it in your report.');
    }

    public function destroy(ConfiguratorSession $design): RedirectResponse
    {
        abort_unless($design->isOwnedBy(Auth::user()), 403);

        $name = $design->name;
        $design->delete();

        return redirect()
            ->route('configurator.index')
            ->with('status', '"'.$name.'" has been deleted.');
    }

    // The AI Colour Customiser (FR17, FR18)

    /** Ask Gemini for a colourway. */
    public function recommend(Request $request): JsonResponse
    {
        $validated = $request->validate($this->designRules() + [
            'wanted' => ['nullable', 'string', 'max:200'],
            'purpose' => ['required', Rule::in(ColourAdviser::PURPOSES)],
        ], $this->designMessages() + [
            'purpose.required' => 'Please say what the diabolo is mainly for.',
            'purpose.in' => 'Please choose one of the uses offered.',
            'wanted.max' => 'Please keep the description under 200 characters.',
        ]);

        try {
            $recommendation = $this->adviser->recommend(
                (string) ($validated['wanted'] ?? ''),
                $validated['purpose'],
                $this->settleModel($validated)
            );
        } catch (GeminiException $e) {
            return response()->json(['message' => $e->userMessage()], 502);
        }

        return response()->json($recommendation);
    }

    // Shared

    /**
     * What makes a design valid, wherever it arrives from.
     *
     * @return array<string, array<int, mixed>>
     */
    private function designRules(): array
    {
        $colour = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'brand' => ['required', Rule::in(BrandCatalogue::brandKeys())],
            // Checked in withValidator(), as the model depends on the brand.
            'model' => ['required', 'string', 'max:40'],
            'cup_hex' => $colour,
            'axle_hex' => $colour,
            'hub_hex' => $colour,
            'ring_hex' => $colour,
            'washer_hex' => $colour,
            'string_hex' => $colour,
            'stick_hex' => $colour,
        ];
    }

    /** @return array<string, string> */
    private function designMessages(): array
    {
        return [
            'brand.required' => 'Please choose a brand.',
            'brand.in' => 'That is not one of the brands DiaHub offers.',
            'model.required' => 'Please choose a model.',
            'cup_hex.regex' => 'The cup colour was not readable. Please pick it again.',
            'axle_hex.regex' => 'The axle colour was not readable. Please pick it again.',
            'hub_hex.regex' => 'The hub colour was not readable. Please pick it again.',
            'ring_hex.regex' => 'The stability ring colour was not readable. Please pick it again.',
            'washer_hex.regex' => 'The washer colour was not readable. Please pick it again.',
            'string_hex.regex' => 'The string colour was not readable. Please pick it again.',
            'stick_hex.regex' => 'The handstick colour was not readable. Please pick it again.',
        ];
    }

    /**
     * A model must belong to the chosen brand.
     *
     * @param  array<string, mixed>  $validated
     */
    private function settleModel(array $validated): array
    {
        $validated['model'] = BrandCatalogue::modelKeyFor(
            $validated['brand'],
            $validated['model'] ?? null
        );

        // A brand with its own hubs, washers or axles only takes those.
        return BrandCatalogue::settleParts($validated);
    }

    /**
     * The configurator page, however it was reached.
     *
     * @param  array{brand:string, cup_hex:string, axle_hex:string, string_hex:string}  $design
     */
    private function page(Request $request, array $design, ?ConfiguratorSession $saved = null): View
    {
        return view('configurator.index', [
            'brands' => BrandCatalogue::forView(),
            'axles' => BrandCatalogue::AXLES,
            'strings' => BrandCatalogue::STRINGS,
            'sticks' => BrandCatalogue::STICKS,
            'hubs' => BrandCatalogue::HUBS,
            'rings' => BrandCatalogue::RINGS,
            'washers' => BrandCatalogue::WASHERS,
            'design' => $design,
            'saved' => $saved,
            'mine' => $this->minesFor($request),
            'purposes' => ColourAdviser::PURPOSE_LABELS,
            // Tell the user plainly when a recommendation cannot work.
            'aiReady' => $this->adviser->isConfigured(),
            'axleRadius' => BrandCatalogue::AXLE_RADIUS,
            'axleGaps' => BrandCatalogue::AXLE_GAPS,

            // The axle import map for the page.
            'threeImports' => self::importsFor(config('diahub.three_version')),
        ]);
    }

    /**
     * Where the browser fetches Three.js and its OrbitControls add-on.
     *
     * @return array<string, string>
     */
    public static function importsFor(?string $version): array
    {
        $base = 'https://unpkg.com/three@'.trim((string) $version);

        return [
            'three' => $base.'/build/three.module.js',
            'three/addons/' => $base.'/examples/jsm/',
        ];
    }

    /**
     * The signed-in person's own saved designs.
     *
     * @return Collection<int, ConfiguratorSession>
     */
    private function minesFor(Request $request): Collection
    {
        if ($request->user() === null) {
            return collect();
        }

        return ConfiguratorSession::query()
            ->ownedBy($request->user())
            ->newestFirst()
            ->take(self::RECENT_LIMIT)
            ->get();
    }
}
