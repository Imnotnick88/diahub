<?php

namespace App\Support\Siteswap;

/** A diabolo siteswap pattern: parsed, checked, and ready to animate (FR08). */
final class SiteswapPattern
{
    /** Limits that keep a pattern animatable rather than theoretical. */
    public const MAX_HEIGHT = 20;
    public const MAX_BEATS = 32;

    /** @param  list<int>  $heights */
    /**
     * @param  list<int>  $heights
     * @param  list<array{message:string, positions:list<int>}>  $faults
     */
    private function __construct(
        public readonly string $input,
        public readonly array $heights,
        public readonly int $diabolos,
        public readonly array $faults = [],
    ) {
    }

    /**
     * Read a pattern, or say why it is not one.
     *
     * @throws SiteswapException
     */
    /**
     * Read a pattern WITHOUT insisting that it is a valid one.
     *
     * @throws SiteswapException  only when the text cannot be read
     */
    public static function read(string $input): self
    {
        $clean = trim($input);

        if ($clean === '') {
            throw new SiteswapException('Please type a pattern, for example 441.');
        }

        $heights = self::readHeights($clean);

        if ($heights === []) {
            throw new SiteswapException('That does not contain any throws. Try 441, or 42.');
        }

        if (count($heights) > self::MAX_BEATS) {
            throw new SiteswapException(
                'That pattern is '.count($heights).' beats long. Please keep it to '.self::MAX_BEATS.' or fewer.'
            );
        }

        // Nothing but 0s is refused outright rather than shown faulty.
        if (array_sum($heights) === 0) {
            throw new SiteswapException(
                'Every throw is 0, so there is nothing to animate. A 0 means no throw on that beat.'
            );
        }

        $faults = array_values(array_filter([
            self::averageFault($heights),
            self::landingFault($heights),
        ]));

        // A pattern that fails the average rule has no whole diabolo count.
        $diabolos = (int) round(array_sum($heights) / count($heights));

        return new self($clean, $heights, max(1, $diabolos), $faults);
    }

    /**
     * Read a pattern, or say why it is not one.
     *
     * @throws SiteswapException
     */
    public static function parse(string $input): self
    {
        $clean = trim($input);

        if ($clean === '') {
            throw new SiteswapException('Please type a pattern, for example 441.');
        }

        $heights = self::readHeights($clean);

        if ($heights === []) {
            throw new SiteswapException('That does not contain any throws. Try 441, or 42.');
        }

        if (count($heights) > self::MAX_BEATS) {
            throw new SiteswapException(
                'That pattern is '.count($heights).' beats long. Please keep it to '.self::MAX_BEATS.' or fewer.'
            );
        }

        $diabolos = self::checkAverage($heights);
        self::checkLandings($heights);

        return new self($clean, $heights, $diabolos);
    }

    /** Whether a pattern can be read, without raising anything. */
    public static function isValid(string $input): bool
    {
        try {
            self::parse($input);

            return true;
        } catch (SiteswapException) {
            return false;
        }
    }

    // Reading the text

    /**
     * @return list<int>
     * @throws SiteswapException
     */
    private static function readHeights(string $input): array
    {
        $compact = preg_replace('/[\s,]+/', '', strtolower($input)) ?? '';

        // Decimal positions are not supported.
        if (str_contains($compact, '.')) {
            throw new SiteswapException(
                'Write the pattern as plain numbers, for example 441. '
                .'Positions along the string are not used here.'
            );
        }

        $heights = [];

        foreach (str_split($compact) as $character) {
            $height = match (true) {
                ctype_digit($character) => (int) $character,
                $character >= 'a' && $character <= 'k' => 10 + (ord($character) - ord('a')),
                default => throw new SiteswapException(
                    '"'.$character.'" is not a throw height. Use 0 to 9, or a to k for heights above nine.'
                ),
            };

            if ($height > self::MAX_HEIGHT) {
                throw new SiteswapException(
                    'A throw of '.$height.' is higher than this simulator animates. '
                    .'The tallest is '.self::MAX_HEIGHT.'.'
                );
            }

            $heights[] = $height;
        }

        return $heights;
    }

    // The two rules

    /**
     * Rule one, as a fault rather than as a refusal.
     *
     * @param  list<int>  $heights
     * @return array{message:string, positions:list<int>}|null
     */
    private static function averageFault(array $heights): ?array
    {
        $period = count($heights);
        $sum = array_sum($heights);

        if ($sum % $period === 0) {
            return null;
        }

        return [
            'message' => 'The throws average '.round($sum / $period, 2).', which is not a whole number. '
                .'The average has to come out whole because it is the number of diabolos being used, '
                .'so no run of this pattern can keep the same diabolos going.',
            'positions' => [],
        ];
    }

    /**
     * Rule two, as a fault rather than as a refusal.
     *
     * @param  list<int>  $heights
     * @return array{message:string, positions:list<int>}|null
     */
    private static function landingFault(array $heights): ?array
    {
        $period = count($heights);
        $seen = [];
        $clashes = [];
        $guilty = [];

        foreach ($heights as $beat => $height) {
            $lands = ($beat + $height) % $period;

            if (isset($seen[$lands])) {
                $clashes[] = 'throws '.($seen[$lands] + 1).' and '.($beat + 1);
                $guilty[] = $seen[$lands];
                $guilty[] = $beat;

                continue;
            }

            $seen[$lands] = $beat;
        }

        if ($guilty === []) {
            return null;
        }

        return [
            'message' => 'Two diabolos arrive at once: '.implode(', ', $clashes)
                .' land on the same beat. Watch them meet in the air.',
            'positions' => array_values(array_unique($guilty)),
        ];
    }

    /**
     * Rule one: the average must be whole, and it is the number of diabolos.
     *
     * @param  list<int>  $heights
     * @throws SiteswapException
     */
    private static function checkAverage(array $heights): int
    {
        $period = count($heights);
        $sum = array_sum($heights);

        if ($sum === 0) {
            throw new SiteswapException(
                'Every throw is 0, so there is nothing to animate. A 0 means no throw on that beat.'
            );
        }

        if ($sum % $period !== 0) {
            throw new SiteswapException(
                'The throws average '.round($sum / $period, 2).', which is not a whole number, '
                .'so this is not a valid pattern. The average has to come out whole because it '
                .'is the number of diabolos being used.'
            );
        }

        return intdiv($sum, $period);
    }

    /**
     * Rule two: no two diabolos land together.
     *
     * @param  list<int>  $heights
     * @throws SiteswapException
     */
    private static function checkLandings(array $heights): void
    {
        $period = count($heights);
        $seen = [];

        foreach ($heights as $beat => $height) {
            $lands = ($beat + $height) % $period;

            if (isset($seen[$lands])) {
                throw new SiteswapException(
                    'Throws '.($seen[$lands] + 1).' and '.($beat + 1).' would both land on the same beat, '
                    .'so two diabolos would arrive at once. Change one of their heights.'
                );
            }

            $seen[$lands] = $beat;
        }
    }

    // What the animation and the page need

    public function period(): int
    {
        return count($this->heights);
    }

    public function maxHeight(): int
    {
        return max($this->heights);
    }

    /**
     * Landing beat of each throw, counted from one.
     *
     * @return list<int>
     */
    public function landingBeats(): array
    {
        $period = $this->period();
        $landings = [];

        foreach ($this->heights as $beat => $height) {
            $landings[] = $height === 0 ? 0 : (($beat + $height) % $period) + 1;
        }

        return $landings;
    }

    /** A plain sentence describing the pattern. */
    /** Whether this pattern breaks no rules. */
    public function isSound(): bool
    {
        return $this->faults === [];
    }

    /**
     * Which throws are to blame, as a 0-based position per throw.
     *
     * @return list<bool>
     */
    public function blame(): array
    {
        $blamed = array_fill(0, count($this->heights), false);

        foreach ($this->faults as $fault) {
            foreach ($fault['positions'] as $at) {
                $blamed[$at] = true;
            }
        }

        return $blamed;
    }

    public function describe(): string
    {
        if (! $this->isSound()) {
            $sum = array_sum($this->heights);

            return round($sum / $this->period(), 2).' diabolos on average'
                .', '.$this->period().' '.($this->period() === 1 ? 'beat' : 'beats')
                .', tallest throw '.$this->maxHeight();
        }

        return $this->diabolos.' '.($this->diabolos === 1 ? 'diabolo' : 'diabolos')
            .', '.$this->period().' '.($this->period() === 1 ? 'beat' : 'beats')
            .', tallest throw '.$this->maxHeight();
    }

    /**
     * The shape the animation is handed.
     *
     * @return array{input:string, diabolos:int, period:int, maxHeight:int, heights:list<int>}
     */
    public function toArray(): array
    {
        return [
            'input' => $this->input,
            'diabolos' => $this->diabolos,
            'period' => $this->period(),
            'maxHeight' => $this->maxHeight(),
            'heights' => $this->heights,
        ];
    }
}
