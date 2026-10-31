<?php

namespace App\Console\Commands;

use App\Models\Tutorial;
use App\Support\SkillLevelClassifier;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Re-applies the skill level rules to tutorials already in the library. */
class ClassifyTutorials extends Command
{
    protected $signature = 'tutorials:classify
        {--dry-run : Show what would change without writing anything}';

    protected $description = 'Re-apply the skill level rules to every tutorial in the library';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $tutorials = Tutorial::query()->orderBy('id')->get();

        if ($tutorials->isEmpty()) {
            $this->warn('There are no tutorials to classify.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line($dryRun ? 'DRY RUN - nothing will be written.' : 'Re-classifying tutorials.');
        $this->line('Reading '.$tutorials->count().' tutorials.');
        $this->newLine();

        $changes = [];
        $unmatched = 0;

        foreach ($tutorials as $tutorial) {
            $level = SkillLevelClassifier::classify(
                (string) $tutorial->playlist_title,
                (string) $tutorial->title,
            );

            if ($level === null) {
                $unmatched++;

                continue;
            }

            if ($level === $tutorial->skill_level) {
                continue;
            }

            $changes[] = [
                'tutorial' => $tutorial,
                'from' => $tutorial->skill_level,
                'to' => $level,
            ];
        }

        if ($changes === []) {
            $this->info('Every tutorial already carries the level the rules would give it.');
            $this->line($unmatched.' matched no rule and were left alone.');

            return self::SUCCESS;
        }

        // Summarise the moves rather than printing hundreds of rows.
        $summary = [];

        foreach ($changes as $change) {
            $key = $change['from'].' -> '.$change['to'];
            $summary[$key] = ($summary[$key] ?? 0) + 1;
        }

        $rows = [];

        foreach ($summary as $move => $count) {
            [$from, $to] = explode(' -> ', $move);
            $rows[] = [$from, $to, $count];
        }

        $this->table(['From', 'To', 'Tutorials'], $rows);

        // Shows a few examples so the rules can be checked first.
        $this->newLine();
        $this->line('Examples:');

        foreach (array_slice($changes, 0, 8) as $change) {
            $this->line(sprintf(
                '  %-11s -> %-12s %s',
                $change['from'],
                $change['to'],
                Str::limit($change['tutorial']->title, 52)
            ));
        }

        if (count($changes) > 8) {
            $this->line('  ... and '.(count($changes) - 8).' more.');
        }

        $this->newLine();
        $this->line($unmatched.' tutorials matched no rule and will be left alone.');
        $this->newLine();

        if ($dryRun) {
            $this->info('Dry run complete. '.count($changes).' would be re-classified.');
            $this->line('Run it again without --dry-run to apply them.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Apply these '.count($changes).' changes?', true)) {
            $this->line('Nothing was changed.');

            return self::SUCCESS;
        }

        // Grouped into one UPDATE per level rather than one per tutorial.
        $byLevel = [];

        foreach ($changes as $change) {
            $byLevel[$change['to']][] = $change['tutorial']->getKey();
        }

        foreach ($byLevel as $level => $ids) {
            Tutorial::query()->whereKey($ids)->update(['skill_level' => $level]);
            $this->line('  '.count($ids).' set to '.$level);
        }

        $this->newLine();
        $this->info('Done. '.count($changes).' tutorials re-classified.');
        $this->newLine();

        return self::SUCCESS;
    }
}
