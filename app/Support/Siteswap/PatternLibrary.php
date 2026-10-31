<?php

namespace App\Support\Siteswap;

/** A short list of patterns worth starting from. */
class PatternLibrary
{
    /** @var list<array{pattern:string, name:string, note:string, level:string}> */
    public const PRESETS = [
        [
            'pattern' => '2',
            'name' => 'Two-diabolo shuffle',
            'note' => 'The starting point for two diabolos: every throw the same height.',
            'level' => 'beginner',
        ],
        [
            'pattern' => '3',
            'name' => 'Three-diabolo cascade',
            'note' => 'Three diabolos, all thrown to the same height.',
            'level' => 'advanced',
        ],
        [
            'pattern' => '42',
            'name' => 'High low',
            'note' => 'One high throw and one low, which swaps the order the diabolos come down in.',
            'level' => 'intermediate',
        ],
                [
            'pattern' => '441',
            'name' => 'High high low',
            'note' => 'Two high throws then a quick one, leaving room for a stick trick on the 1.',
            'level' => 'advanced',
        ],
        [
            'pattern' => '5201',
            'name' => 'Two-diabolo high throw',
            'note' => 'Two diabolos. The 0 is an empty beat, which is where a pirouette fits.',
            'level' => 'intermediate',
        ],
        [
            'pattern' => '531',
            'name' => 'Five three one',
            'note' => 'Three diabolos with one throw at each of three heights.',
            'level' => 'advanced',
        ],
    ];

    /**
     * The presets with their parsed figures.
     *
     * @return list<array{pattern:string, name:string, note:string, level:string, diabolos:int, period:int}>
     */
    public static function all(): array
    {
        $presets = [];

        foreach (self::PRESETS as $preset) {
            // Skip presets that no longer parse.
            try {
                $parsed = SiteswapPattern::parse($preset['pattern']);
            } catch (SiteswapException) {
                continue;
            }

            $presets[] = $preset + [
                'diabolos' => $parsed->diabolos,
                'period' => $parsed->period(),
            ];
        }

        return $presets;
    }

    public static function default(): string
    {
        return self::PRESETS[2]['pattern'];
    }
}
