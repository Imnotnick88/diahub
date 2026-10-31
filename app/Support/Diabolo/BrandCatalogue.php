<?php

namespace App\Support\Diabolo;

/** The four diabolo brands the configurator offers (FR21). */
class BrandCatalogue
{
    /**
     * How the configurator reads the shape numbers (1 unit = 100mm):
     *  - rim: cup radius at the lip
     *  - length: reach of one cup, from the axle to the lip
     *  - hub, ring: radii as fractions of the rim (ring is null when there is none)
     *  - hubRise, ringRise: share of the length the hub and ring take up
     *  - flare: curve of the wall (1 is a straight cone)
     *  - step, stepIn: height and width of the ledge inside the bowl
     *  - lip: radius of the rolled bead at the rim
     */

    /** The visible stem between the two cups. */
    public const AXLE_RADIUS = 0.055;

    /** The gap the published dimensions were taken across. */
    public const REFERENCE_GAP = 0.16;

    /**
     * @var array<string, array{name:string, blurb:string, origin:string, measured:bool, source:?string, shape:array{rim:float, length:float, hub:float, flare:float, lip:float}, cups:list<array{name:string, hex:string}>}>
     */
    public const BRANDS = [

        // Sundia is the one modelled from real figures.
        'sundia' => [
            'name' => 'Sundia',
            'blurb' => 'Near-straight walls and a deep cup, 125mm across and 145mm wide. The most widely played diabolo in the world, and the shape most other makers are measured against.',
            'origin' => 'Taiwan',
            // Where the parts can be bought, linked from the configurator.
            'shop' => ['name' => 'Sundia', 'url' => 'https://www.sundiasports.com/en/product.html'],
            'measured' => true,
            'source' => 'Published dimensions for the Sundia Evolution G2 and Shining: 125-127mm diameter, 140-145mm width, 248-255g.',
            'shape' => ['rim' => 0.625, 'length' => 0.645, 'hub' => 0.45, 'ring' => 0.70,
                        'hubRise' => 0.16, 'ringRise' => 0.20, 'flare' => 0.85, 'lip' => 0.038,
                        'step' => 0.38, 'stepIn' => 0.075],

            // Sundia's own model range.
            'models' => [
                ['key' => 'evo', 'name' => 'EVO', 'parts' => ['cup', 'axle', 'ring', 'hub', 'washer', 'string', 'stick']],
                // The Magforce has its own shape and colour range.
                [
                    'key' => 'magforce',
                    'name' => 'Magforce',
                    'parts' => ['cup', 'axle', 'hub', 'washer', 'string', 'stick'],
                    'shape' => ['style' => 'bowl', 'rim' => 0.625, 'length' => 0.66, 'neck' => 0.18,
                                'neckRise' => 0.065, 'hub' => 0.18, 'hubLip' => 0.004, 'hubFlare' => 1.0,
                                'fullness' => 1.9, 'lip' => 0.05, 'floor' => 0.36, 'floorStep' => 0.03,
                                'gloss' => false, 'solidBase' => 0.60, 'vSlope' => 0.60, 'solidRim' => 0.07],
                    'fixedCups' => true,
                    'cups' => [
                        ['name' => 'Pure White', 'hex' => '#F4F4F2', 'finish' => 'plastic'],
                        ['name' => 'Red', 'hex' => '#E2262E', 'finish' => 'translucent'],
                        ['name' => 'Blue', 'hex' => '#1E8FE0', 'finish' => 'translucent'],
                        ['name' => 'Turquoise', 'hex' => '#3CCBE2', 'finish' => 'translucent'],
                        ['name' => 'Clear', 'hex' => '#DDE4E7', 'finish' => 'translucent'],
                        ['name' => 'Gold', 'hex' => '#C8892E', 'finish' => 'translucent'],
                        ['name' => 'Black', 'hex' => '#1A1A1A', 'finish' => 'plastic'],
                        ['name' => 'Lime', 'hex' => '#C8EA3C', 'finish' => 'translucent'],
                        ['name' => 'Green', 'hex' => '#4FDB5E', 'finish' => 'translucent'],
                        ['name' => 'Pink', 'hex' => '#F0359A', 'finish' => 'translucent'],
                    ],
                ],
                // The Falcon: the Magforce's shape with a patterned, frosted cup.
                //  - lobes: number of coloured tongues round the cup
                //  - colourTo: how far up the solid colour reaches
                //  - lobesTo: how far up the tongues reach
                [
                    'key' => 'falcon',
                    'name' => 'Falcon',
                    'parts' => ['cup', 'axle', 'hub', 'washer', 'string', 'stick'],
                    'shapeFrom' => 'magforce',
                    'shape' => ['pattern' => 'falcon', 'lobes' => 6, 'colourTo' => 0.36, 'lobesTo' => 0.68,
                                'solidBase' => 0, 'solidRim' => 0],
                    'fixedCups' => true,
                    'cups' => [
                        ['name' => 'Clear', 'hex' => '#E9EDF0', 'finish' => 'falcon'],
                        ['name' => 'Bronze', 'hex' => '#B98B5A', 'finish' => 'falcon'],
                        ['name' => 'Orange', 'hex' => '#F5A040', 'finish' => 'falcon'],
                        ['name' => 'Yellow', 'hex' => '#E3E52C', 'finish' => 'falcon'],
                        ['name' => 'Lime', 'hex' => '#9BE860', 'finish' => 'falcon'],
                        ['name' => 'Turquoise', 'hex' => '#22D3DB', 'finish' => 'falcon'],
                        ['name' => 'Blue', 'hex' => '#26B6F0', 'finish' => 'falcon'],
                        ['name' => 'Purple', 'hex' => '#B07CE6', 'finish' => 'falcon'],
                        ['name' => 'Pink', 'hex' => '#F2708E', 'finish' => 'falcon'],
                    ],
                ],
            ],
            'cups' => [
                ['name' => 'Pearl White', 'hex' => '#EDEDEA'],
                ['name' => 'Signal Red', 'hex' => '#D2362F'],
                ['name' => 'Cobalt', 'hex' => '#2B5FD9'],
                ['name' => 'Lime', 'hex' => '#A7D930'],
                ['name' => 'Graphite', 'hex' => '#3A3A3A'],
                ['name' => 'Amber', 'hex' => '#E8A33D'],
            ],
        ],

        // Taibolo: rounded like the Diabolo Design, with its own cups and hubs.
        'taibolo' => [
            'name' => 'Taibolo',
            'blurb' => 'Round, glossy bowls on a short silver axle, with a white or black hub. Takes the longer Diabolo Design axles as well.',
            'origin' => 'Taiwan',
            // Where the parts can be bought, linked from the configurator.
            'shop' => ['name' => 'Taibolo International', 'url' => 'https://en.taibolo.tw/shop/'],
            'measured' => false,
            'source' => null,
            'shape' => ['style' => 'bowl', 'rim' => 0.60, 'length' => 0.66, 'neck' => 0.18,
                        'neckRise' => 0.10, 'hub' => 0.30, 'hubLip' => 0.004, 'hubFlare' => 1.3,
                        'fullness' => 2.1, 'lip' => 0.04, 'floor' => 0.30, 'floorStep' => 0.02],

            'models' => [
                ['key' => 'standard', 'name' => 'Standard', 'parts' => ['cup', 'axle', 'hub', 'washer', 'string', 'stick']],
            ],

            // One washer only: white.
            'washers' => [
                ['name' => 'White', 'hex' => '#F3F3F0', 'finish' => 'plastic'],
            ],

            // Only these colours, with no free colour picker beside them.
            'fixedCups' => true,
            'cups' => [
                ['name' => 'Gold', 'hex' => '#E1A11C'],
                ['name' => 'White', 'hex' => '#F4F4F2'],
                ['name' => 'Green', 'hex' => '#2FD072'],
                ['name' => 'Yellow', 'hex' => '#F3D21A'],
                ['name' => 'Pink', 'hex' => '#F4B9C8'],
                ['name' => 'Ice Blue', 'hex' => '#C8D2EE'],
            ],
            'hubs' => [
                ['name' => 'White', 'hex' => '#F0F0EE', 'finish' => 'plastic'],
                ['name' => 'Black', 'hex' => '#1C1C1C', 'finish' => 'plastic'],
            ],
            'axles' => [
                ['name' => 'Short', 'hex' => '#C3C7C8', 'finish' => 'metal', 'type' => 'rod-short', 'default' => true],
            ],
            'importAxlesFrom' => ['diabolo-design', 'mydiabolo'],
        ],

        'mydiabolo' => [
            'name' => 'MyDiabolo',
            'blurb' => 'The widest rim of the four and the shortest body, on a long silver axle with a flared black or white hub. Heavy at the edge, so it holds its spin for an unusually long time.',
            'origin' => 'Malaysia',
            // Where the parts can be bought, linked from the configurator.
            'shop' => ['name' => 'MyDiabolo', 'url' => 'https://www.mydiabolo.com/online-purchase'],
            'measured' => false,
            'source' => null,
            // `hubCurve` makes the hub flare like a trumpet towards the cup.
            'shape' => ['rim' => 0.58, 'length' => 0.56, 'hub' => 0.30, 'ring' => null,
                        'hubRise' => 0.18, 'ringRise' => 0.0, 'flare' => 0.28, 'lip' => 0.034,
                        'step' => 0.44, 'stepIn' => 0.058, 'hubCurve' => 1.8],

            // One model until this brand's own range has been researched.
            'models' => [
                ['key' => 'standard', 'name' => 'Standard', 'parts' => ['cup', 'axle', 'hub', 'washer', 'string', 'stick']],
            ],

            // One washer only: black.
            'washers' => [
                ['name' => 'Black', 'hex' => '#1D1D1D', 'finish' => 'plastic'],
            ],

            // The hub: black or white, black as standard.
            'hubs' => [
                ['name' => 'Black', 'hex' => '#1B1B1B', 'finish' => 'plastic', 'default' => true],
                ['name' => 'White', 'hex' => '#EFEFEC', 'finish' => 'plastic'],
            ],

            // Own long axle, plus Taibolo's short one and all Diabolo Design lengths.
            'axles' => [
                ['name' => 'Long', 'hex' => '#C3C7CD', 'finish' => 'metal', 'type' => 'rod-md-long', 'default' => true],
            ],
            'importAxlesFrom' => ['taibolo', 'diabolo-design'],

            'cups' => [
                ['name' => 'Fluoro Orange', 'hex' => '#FF6B2C'],
                ['name' => 'Ice Blue', 'hex' => '#8FC9E8'],
                ['name' => 'Forest', 'hex' => '#2E6B45'],
                ['name' => 'Magenta', 'hex' => '#D6349B'],
                ['name' => 'Bone', 'hex' => '#E6E1D6'],
                ['name' => 'Midnight', 'hex' => '#20263A'],
            ],
        ],

        // Diabolo Design: the rounded diabolo, drawn with the 'bowl' style.
        //  - rim, length: rim radius and cup reach
        //  - neck, neckRise: where the hub meets the bowl, and how much length it takes
        //  - fullness: bowl curve (2 is an ellipse, lower is more V-shaped)
        //  - lip: rim bead radius
        //  - hub, hubLip, hubFlare: hub base radius, edge thickness and side curve
        //  - floor, floorStep: inner floor radius and the height of its raised edge
        'diabolo-design' => [
            'name' => 'Diabolo Design',
            'blurb' => 'Two deep, rounded bowls on a plain silver axle. The hub is moulded as a short neck and comes in the cup colours or black, with a black carbon washer inside.',
            'origin' => 'Japan',
            // Where the parts can be bought, linked from the configurator.
            'shop' => ['name' => 'Japan Diabolo Association shop', 'url' => 'https://diabolo.shop-pro.jp/?mode=grp&gid=3045822'],
            'measured' => false,
            'source' => null,
            'shape' => ['style' => 'bowl', 'rim' => 0.625, 'length' => 0.70, 'neck' => 0.20,
                        'neckRise' => 0.12, 'hub' => 0.36, 'hubLip' => 0.005, 'hubFlare' => 1.8, 'fullness' => 1.8, 'lip' => 0.05,
                        'floor' => 0.33, 'floorStep' => 0.025],

            'models' => [
                ['key' => 'standard', 'name' => 'Standard', 'parts' => ['cup', 'axle', 'hub', 'washer', 'string', 'stick']],
            ],

            // Fixed colours only, with the hub a shade darker than the cup.
            'fixedCups' => true,
            'hubShade' => 0.72,
            'cups' => [
                ['name' => 'White', 'hex' => '#F2F1EC'],
                ['name' => 'Blue', 'hex' => '#1F5FCF'],
                ['name' => 'Purple', 'hex' => '#8A3FD1'],
                ['name' => 'Green', 'hex' => '#2FA34F'],
                ['name' => 'Light Blue', 'hex' => '#6EC3F0'],
                ['name' => 'Red', 'hex' => '#D22B2B'],
                ['name' => 'Sakura Pink', 'hex' => '#F5B5C8'],
            ],

            // The hub: the cup colours, plus black.
            'hubs' => [
                ['name' => 'White', 'hex' => '#F2F1EC', 'finish' => 'plastic'],
                ['name' => 'Blue', 'hex' => '#1F5FCF', 'finish' => 'plastic'],
                ['name' => 'Purple', 'hex' => '#8A3FD1', 'finish' => 'plastic'],
                ['name' => 'Green', 'hex' => '#2FA34F', 'finish' => 'plastic'],
                ['name' => 'Light Blue', 'hex' => '#6EC3F0', 'finish' => 'plastic'],
                ['name' => 'Red', 'hex' => '#D22B2B', 'finish' => 'plastic'],
                ['name' => 'Sakura Pink', 'hex' => '#F5B5C8', 'finish' => 'plastic'],
                ['name' => 'Black', 'hex' => '#1E1E1E', 'finish' => 'plastic'],
            ],

            // One washer only: the black carbon one.
            'washers' => [self::CARBON_WASHER],

            // Four plain silver axles that differ only in length.
            'axles' => [
                ['name' => 'Short', 'hex' => '#C3C7C9', 'finish' => 'metal', 'type' => 'rod-short'],
                ['name' => 'Medium', 'hex' => '#C3C7CA', 'finish' => 'metal', 'type' => 'rod-medium', 'default' => true],
                ['name' => 'Long', 'hex' => '#C3C7CB', 'finish' => 'metal', 'type' => 'rod-long'],
                ['name' => 'Super-long', 'hex' => '#C3C7CC', 'finish' => 'metal', 'type' => 'rod-super-long'],
            ],
        ],
    ];

    /** The black carbon washer: a flat disc with a woven carbon face. */
    public const CARBON_WASHER = ['name' => 'Black Carbon', 'hex' => '#1B1C1E', 'finish' => 'weave', 'from' => 'diabolo-design'];

    /**
     * Hub colours.
     *
     * @var list<array{name:string, hex:string}>
     */
    public const HUBS = [
        ['name' => 'White', 'hex' => '#F0EFEB', 'finish' => 'plastic'],
        ['name' => 'Grey', 'hex' => '#9B9B96', 'finish' => 'plastic'],
        ['name' => 'Black', 'hex' => '#232323', 'finish' => 'plastic'],
        ['name' => 'Red', 'hex' => '#C9342C', 'finish' => 'plastic'],
        ['name' => 'Orange', 'hex' => '#EE8034', 'finish' => 'plastic'],
        ['name' => 'Yellow', 'hex' => '#D9CF3C', 'finish' => 'plastic'],
        ['name' => 'Green', 'hex' => '#3DAE54', 'finish' => 'plastic'],
        ['name' => 'Turquoise', 'hex' => '#49BBAE', 'finish' => 'plastic'],
        ['name' => 'Blue', 'hex' => '#1F6FC4', 'finish' => 'plastic'],
        ['name' => 'Purple', 'hex' => '#7B45B8', 'finish' => 'plastic'],
        ['name' => 'Pink', 'hex' => '#E0459B', 'finish' => 'plastic'],
    ];

    /**
     * Stability ring colours.
     *
     * @var list<array{name:string, hex:string}>
     */
    public const RINGS = [
        ['name' => 'White', 'hex' => '#EFEEE9', 'finish' => 'plastic'],
        ['name' => 'Grey', 'hex' => '#8E8E89', 'finish' => 'plastic'],
        ['name' => 'Dark Grey', 'hex' => '#55585C', 'finish' => 'plastic'],
        ['name' => 'Black', 'hex' => '#1E1E1E', 'finish' => 'plastic'],
        ['name' => 'Red', 'hex' => '#C32E26', 'finish' => 'plastic'],
        ['name' => 'Orange', 'hex' => '#F0872F', 'finish' => 'plastic'],
        ['name' => 'Yellow', 'hex' => '#DDD23F', 'finish' => 'plastic'],
        ['name' => 'Turquoise', 'hex' => '#53C2B6', 'finish' => 'plastic'],
        ['name' => 'Blue', 'hex' => '#4FA9DE', 'finish' => 'plastic'],
        ['name' => 'Purple', 'hex' => '#8049C0', 'finish' => 'plastic'],
        ['name' => 'Pink', 'hex' => '#E54C9F', 'finish' => 'plastic'],
    ];

    /**
     * Washer colours.
     *
     * @var list<array{name:string, hex:string}>
     */
    public const WASHERS = [
        ['name' => 'White', 'hex' => '#F2F1ED', 'finish' => 'plastic'],
        ['name' => 'Grey', 'hex' => '#97968F', 'finish' => 'plastic'],
        ['name' => 'Black', 'hex' => '#1F1F1F', 'finish' => 'plastic'],
        ['name' => 'Red', 'hex' => '#CB3029', 'finish' => 'plastic'],
        ['name' => 'Orange', 'hex' => '#EF8231', 'finish' => 'plastic'],
        ['name' => 'Yellow', 'hex' => '#DCD03B', 'finish' => 'plastic'],
        ['name' => 'Green', 'hex' => '#3FB056', 'finish' => 'plastic'],
        ['name' => 'Turquoise', 'hex' => '#4BBEB2', 'finish' => 'plastic'],
        ['name' => 'Blue', 'hex' => '#2272C6', 'finish' => 'plastic'],
        ['name' => 'Purple', 'hex' => '#7D47BA', 'finish' => 'plastic'],
        ['name' => 'Pink', 'hex' => '#E2479D', 'finish' => 'plastic'],

        // Materials rather than colours: matte carbon and bare metal.
        ['name' => 'Carbon', 'hex' => '#2A2C2E', 'finish' => 'carbon'],
        ['name' => 'Metal +8g', 'hex' => '#C2C5C9', 'finish' => 'metal'],
        ['name' => 'Metal +17g', 'hex' => '#9DA2A8', 'finish' => 'metal'],

        // The woven carbon disc, the same one the Diabolo Design takes.
        self::CARBON_WASHER,
    ];

    /**
     * Axle finishes, shared across the brands.
     *
     * @var list<array{name:string, hex:string}>
     */
    public const AXLES = [
        ['name' => 'Black', 'hex' => '#242424', 'finish' => 'metal', 'type' => 'fixed'],
        ['name' => 'Silver', 'hex' => '#D5D7DA', 'finish' => 'metal', 'type' => 'fixed'],
        ['name' => 'Gold', 'hex' => '#C09A4B', 'finish' => 'metal', 'type' => 'fixed'],
        ['name' => 'Blue', 'hex' => '#2E9BD4', 'finish' => 'metal', 'type' => 'fixed'],
        ['name' => 'Red', 'hex' => '#A62A26', 'finish' => 'metal', 'type' => 'fixed'],
        ['name' => 'Black Wide', 'hex' => '#2B2E30', 'finish' => 'metal', 'type' => 'wide'],
        ['name' => 'Rose Gold', 'hex' => '#B07A72', 'finish' => 'metal', 'type' => 'wide'],
        ['name' => 'Narrow', 'hex' => '#B9BCC0', 'finish' => 'metal', 'type' => 'narrow'],
        ['name' => '5-B Bearing', 'hex' => '#4A4F57', 'finish' => 'metal', 'type' => 'bearing'],
    ];

    /**
     * Gap each axle type holds between the cups.
     *
     * @var array<string, float>
     */
    public const AXLE_GAPS = [
        // Published by Sundia for the Shining.
        'narrow' => 0.06,
        // Not published; it sits between the two that are.
        'fixed' => 0.13,
        // The 16mm fixed axle and the gap the width was measured across.
        'wide' => self::REFERENCE_GAP,
        // Published: the triple bearing axle.
        'bearing' => 0.20,

        // Diabolo Design silver axles: short, medium, long and super-long.
        'rod-short' => 0.05,
        'rod-medium' => 0.08,
        'rod-long' => 0.11,
        'rod-super-long' => 0.13,

        // MyDiabolo's own long silver axle.
        'rod-md-long' => 0.16,
    ];

    /** The kind of axle a colour belongs to, defaulting to a plain fixed one. */
    public static function axleType(?string $hex): string
    {
        foreach (self::allAxles() as $axle) {
            if ($hex !== null && strcasecmp($axle['hex'], $hex) === 0) {
                return $axle['type'];
            }
        }

        return 'fixed';
    }

    public static function axleGap(?string $hex): float
    {
        return self::AXLE_GAPS[self::axleType($hex)] ?? self::AXLE_GAPS['fixed'];
    }

    /**
     * The axles a brand offers: its own, plus any it imports from another brand.
     *
     * @return list<array<string, mixed>>
     */
    public static function axlesFor(string $brandKey): array
    {
        $brand = self::BRANDS[self::brandKeyFor($brandKey)];
        $own = $brand['axles'] ?? [];

        if (! isset($brand['importAxlesFrom'])) {
            return $own;
        }

        // Each source brand's own axles, minus lengths this brand already has.
        $types = array_column($own, 'type');
        $all = $own;

        foreach ((array) $brand['importAxlesFrom'] as $sourceKey) {
            $source = self::BRANDS[$sourceKey] ?? null;

            foreach ($source['axles'] ?? [] as $axle) {
                if (! in_array($axle['type'], $types, true)) {
                    unset($axle['default']);
                    $all[] = $axle + ['importedFrom' => $source['name'], 'from' => $sourceKey];
                }
            }
        }

        return $all;
    }

    /**
     * Every axle offered anywhere: the shared list plus any brand's own.
     *
     * @return list<array<string, mixed>>
     */
    public static function allAxles(): array
    {
        $all = self::AXLES;

        foreach (self::BRANDS as $brand) {
            foreach ($brand['axles'] ?? [] as $axle) {
                $all[] = $axle;
            }
        }

        return $all;
    }

    /**
     * String colours.
     *
     * @var list<array{name:string, hex:string}>
     */
    public const STRINGS = [
        ['name' => 'Ceramic White', 'hex' => '#F2F1EC', 'finish' => 'plastic'],
        ['name' => 'Black', 'hex' => '#1A1A1A', 'finish' => 'plastic'],
        ['name' => 'Fluoro Yellow', 'hex' => '#E4F03A', 'finish' => 'plastic'],
        ['name' => 'Red', 'hex' => '#CE2E2E', 'finish' => 'plastic'],
        ['name' => 'Sky', 'hex' => '#63B9E8', 'finish' => 'plastic'],
    ];

    /**
     * Handstick colours.
     *
     * @var list<array{name:string, hex:string, finish:string}>
     */
    public const STICKS = [
        ['name' => 'Black', 'hex' => '#1C1C1C', 'finish' => 'plastic'],
        ['name' => 'White', 'hex' => '#EFEFEA', 'finish' => 'plastic'],
        ['name' => 'Red', 'hex' => '#C0392B', 'finish' => 'plastic'],
        ['name' => 'Blue', 'hex' => '#1F6FB2', 'finish' => 'plastic'],
        ['name' => 'Yellow', 'hex' => '#E2C53A', 'finish' => 'plastic'],
        ['name' => 'Green', 'hex' => '#3FA64A', 'finish' => 'plastic'],
        ['name' => 'Purple', 'hex' => '#7E4FB0', 'finish' => 'plastic'],
        ['name' => 'Pink', 'hex' => '#E0459A', 'finish' => 'plastic'],
        ['name' => 'Carbon', 'hex' => '#2B2E31', 'finish' => 'carbon'],
    ];

    /** What the page opens with before anything has been chosen. */
    public const DEFAULT_BRAND = 'sundia';

    // Reading the catalogue

    /** @return array<string, array<string, mixed>> */
    public static function brands(): array
    {
        return self::BRANDS;
    }

    /** @return list<string> */
    public static function brandKeys(): array
    {
        return array_keys(self::BRANDS);
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::BRANDS);
    }

    /**
     * One brand, or null when the key is not one of the four.
     *
     * @return array<string, mixed>|null
     */
    public static function brand(string $key): ?array
    {
        return self::BRANDS[$key] ?? null;
    }

    public static function nameOf(string $key): string
    {
        return self::BRANDS[self::brandKeyFor($key)]['name'];
    }

    /** Resolve a brand key, falling back to the default instead of failing. */
    public static function brandKeyFor(mixed $asked): string
    {
        // 'diahub' was the old key for the Diabolo Design.
        if ($asked === 'diahub') {
            return 'diabolo-design';
        }

        return is_string($asked) && self::has($asked) ? $asked : self::DEFAULT_BRAND;
    }

    // Models and their parts

    /**
     * The models a brand sells.
     *
     * @return list<array{key:string, name:string, parts:list<string>}>
     */
    public static function modelsFor(string $brandKey): array
    {
        return self::BRANDS[self::brandKeyFor($brandKey)]['models'];
    }

    /**
     * A brand's model, falling back to its first model.
     *
     * @return array{key:string, name:string, parts:list<string>}
     */
    public static function model(string $brandKey, mixed $modelKey): array
    {
        $models = self::modelsFor($brandKey);

        foreach ($models as $model) {
            if ($model['key'] === $modelKey) {
                return $model;
            }
        }

        return $models[0];
    }

    public static function modelKeyFor(string $brandKey, mixed $asked): string
    {
        return self::model($brandKey, $asked)['key'];
    }

    /** Whether a model has a given part at all. */
    public static function modelHas(string $brandKey, mixed $modelKey, string $part): bool
    {
        return in_array($part, self::model($brandKey, $modelKey)['parts'], true);
    }

    /**
     * The swatches offered for one part of one diabolo.
     *
     * @return list<array{name:string, hex:string}>
     */
    public static function swatchesFor(string $brandKey, string $part, mixed $modelKey = null): array
    {
        $brand = self::BRANDS[self::brandKeyFor($brandKey)];

        return match ($part) {
            'cup' => self::cupsFor($brandKey, $modelKey),
            'axle' => isset($brand['axles']) ? self::axlesFor($brandKey) : self::AXLES,
            'hub' => $brand['hubs'] ?? self::HUBS,
            'ring' => self::RINGS,
            'washer' => $brand['washers'] ?? self::WASHERS,
            'string' => self::STRINGS,
            'stick' => self::STICKS,
            default => [],
        };
    }

    // Colours

    /** Whether a string is a colour this module will store. */
    public static function isColour(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    /**
     * A colour in the one form this module stores, or null when it is not a colour at all.
     */
    public static function colour(mixed $value, ?string $fallback = null): ?string
    {
        return self::isColour($value) ? strtoupper($value) : $fallback;
    }

    /**
     * Name of the matching swatch, or null for a free or AI colour.
     *
     * @param  list<array{name:string, hex:string}>  $swatches
     */
    public static function swatchName(array $swatches, ?string $hex): ?string
    {
        if ($hex === null) {
            return null;
        }

        foreach ($swatches as $swatch) {
            if (strcasecmp($swatch['hex'], $hex) === 0) {
                return $swatch['name'];
            }
        }

        return null;
    }

    /**
     * Every colour offered for a brand.
     *
     * @return list<array{name:string, hex:string}>
     */
    public static function cupsFor(string $brandKey, mixed $modelKey = null): array
    {
        // A model with a range of its own (the Sundia Magforce) uses it.
        return self::model($brandKey, $modelKey)['cups']
            ?? self::BRANDS[self::brandKeyFor($brandKey)]['cups'];
    }

    // A whole configuration

    /**
     * What the page opens with.
     *
     * @return array{brand:string, cup_hex:string, axle_hex:string, string_hex:string}
     */
    public static function defaults(): array
    {
        return [
            'brand' => self::DEFAULT_BRAND,
            'model' => self::BRANDS[self::DEFAULT_BRAND]['models'][0]['key'],
            'cup_hex' => self::BRANDS[self::DEFAULT_BRAND]['cups'][0]['hex'],
            'axle_hex' => self::AXLES[0]['hex'],
            'hub_hex' => self::HUBS[0]['hex'],
            'ring_hex' => self::RINGS[3]['hex'],
            'washer_hex' => self::WASHERS[0]['hex'],
            'string_hex' => self::STRINGS[0]['hex'],
            'stick_hex' => self::STICKS[0]['hex'],
        ];
    }

    /**
     * Read a design, filling in defaults for anything missing or invalid.
     *
     * @param  array<string, mixed>  $input
     * @return array{brand:string, cup_hex:string, axle_hex:string, string_hex:string}
     */
    public static function read(array $input): array
    {
        $defaults = self::defaults();
        $brand = self::brandKeyFor($input['brand'] ?? null);

        return self::settleParts([
            'brand' => $brand,
            'model' => self::modelKeyFor($brand, $input['model'] ?? null),
            // Default cup colour comes from the chosen brand, not the default brand.
            'cup_hex' => self::colour($input['cup_hex'] ?? null, self::BRANDS[$brand]['cups'][0]['hex']),
            'axle_hex' => self::colour($input['axle_hex'] ?? null, $defaults['axle_hex']),
            'hub_hex' => self::colour($input['hub_hex'] ?? null, $defaults['hub_hex']),
            'ring_hex' => self::colour($input['ring_hex'] ?? null, $defaults['ring_hex']),
            'washer_hex' => self::colour($input['washer_hex'] ?? null, $defaults['washer_hex']),
            'string_hex' => self::colour($input['string_hex'] ?? null, $defaults['string_hex']),
            'stick_hex' => self::colour($input['stick_hex'] ?? null, $defaults['stick_hex']),
        ]);
    }

    /**
     * Keep the hub, washer and axle within what the chosen brand takes.
     *
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    public static function settleParts(array $design): array
    {
        $key = self::brandKeyFor($design['brand'] ?? null);
        $brand = self::BRANDS[$key];

        // Fixed-range cups snap a foreign colour to the nearest in range.
        $model = self::model($key, $design['model'] ?? null);
        $cups = self::cupsFor($key, $model['key']);
        $fixed = ! empty($brand['fixedCups']) || ! empty($model['fixedCups']);

        if ($fixed && self::swatchName($cups, $design['cup_hex'] ?? null) === null) {
            $design['cup_hex'] = self::isColour($design['cup_hex'] ?? null)
                ? self::nearestSwatch($design['cup_hex'], $cups)
                : $cups[0]['hex'];
        }

        foreach (['hub' => 'hubs', 'washer' => 'washers', 'axle' => 'axles'] as $part => $list) {
            $field = $part.'_hex';

            if (isset($brand[$list])) {
                $offered = self::swatchesFor($key, $part);

                if (self::swatchName($offered, $design[$field] ?? null) === null) {
                    $design[$field] = self::brandDefault(['list' => $offered], 'list', $design['cup_hex'] ?? null);
                }
            } elseif ($part === 'axle' && str_starts_with(self::axleType($design[$field] ?? null), 'rod-')) {
                $design[$field] = self::AXLES[0]['hex'];
            }
        }

        return $design;
    }

    /**
     * Default part: the one marked default, the hub matching the cup, or the first.
     *
     * @param  array<string, mixed>  $brand
     */
    private static function brandDefault(array $brand, string $list, ?string $cupHex): string
    {
        foreach ($brand[$list] as $swatch) {
            if (! empty($swatch['default'])) {
                return $swatch['hex'];
            }
        }

        if (self::swatchName($brand[$list], $cupHex) !== null) {
            return strtoupper((string) $cupHex);
        }

        return $brand[$list][0]['hex'];
    }

    /**
     * The catalogue as a list for the page's JavaScript.
     *
     * @return list<array<string, mixed>>
     */
    public static function forView(): array
    {
        $brands = [];

        foreach (self::BRANDS as $key => $brand) {
            $brands[] = ['key' => $key] + $brand;
        }

        return $brands;
    }

    /**
     * The swatch that looks most like a colour.
     *
     * @param  list<array{name:string, hex:string}>  $list
     */
    public static function nearestSwatch(string $hex, array $list): string
    {
        [$l, $c, $h] = self::toLch($hex);
        $colourful = $c >= self::COLOURFUL;

        $pool = array_values(array_filter($list, static function (array $s) use ($colourful): bool {
            $chroma = self::toLch($s['hex'])[1];

            return $colourful ? $chroma >= self::COLOURFUL : $chroma < self::GREYISH;
        })) ?: $list;

        $best = $pool[0]['hex'];
        $bestDistance = INF;

        foreach ($pool as $item) {
            [$il, $ic, $ih] = self::toLch($item['hex']);
            $turn = abs($h - $ih);
            $turn = min($turn, 360 - $turn);

            $distance = $colourful
                ? $turn + 0.2 * abs($l - $il) + 0.1 * abs($c - $ic)
                : abs($l - $il) + 0.5 * $ic;

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $item['hex'];
            }
        }

        return $best;
    }

    /** Chroma from which a colour counts as colourful rather than grey. */
    private const COLOURFUL = 10;

    /** Chroma below which a swatch can stand in for a grey. */
    private const GREYISH = 20;

    /**
     * A colour's lightness, chroma and hue angle (CIE LCh).
     *
     * @return array{0:float, 1:float, 2:float}
     */
    private static function toLch(string $hex): array
    {
        [$l, $a, $b] = self::toLab($hex);

        return [$l, sqrt($a * $a + $b * $b), fmod(rad2deg(atan2($b, $a)) + 360, 360)];
    }

    /**
     * A #RRGGBB colour in CIE Lab (D65).
     *
     * @return array{0:float, 1:float, 2:float}
     */
    private static function toLab(string $hex): array
    {
        $linear = array_map(static function (string $pair): float {
            $c = hexdec($pair) / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        [$r, $g, $b] = $linear;

        $x = (0.4124 * $r + 0.3576 * $g + 0.1805 * $b) / 0.95047;
        $y = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        $z = (0.0193 * $r + 0.1192 * $g + 0.9505 * $b) / 1.08883;

        $f = static fn (float $t): float => $t > 0.008856 ? $t ** (1 / 3) : 7.787 * $t + 16 / 116;

        return [116 * $f($y) - 16, 500 * ($f($x) - $f($y)), 200 * ($f($y) - $f($z))];
    }
}
