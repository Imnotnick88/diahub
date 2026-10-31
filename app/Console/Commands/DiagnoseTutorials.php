<?php

namespace App\Console\Commands;

use App\Models\Tutorial;
use App\Support\SkillLevelClassifier;
use Illuminate\Console\Command;

/** Shows what is stored in the tutorials table, for debugging classification. */
class DiagnoseTutorials extends Command
{
    protected $signature = 'tutorials:diagnose';

    protected $description = 'Report what is in the tutorials table and why levels were chosen';

    /**
     * Terms worth counting, to see which vocabulary this channel uses.
     *
     * @var list<string>
     */
    private const PROBES = [
        '單鈴', '单铃', '雙鈴', '双铃', '三鈴', '三铃',
        '直立鈴', '直立铃', '直立',
        '初級', '中級', '進階', '高階',
        'vertax', 'diabolo', '扯鈴', '扯铃',
    ];

    public function handle(): int
    {
        $tutorials = Tutorial::query()->orderBy('id')->get();

        if ($tutorials->isEmpty()) {
            $this->error('The tutorials table is empty.');

            return self::FAILURE;
        }

        $lines = [];
        $lines[] = 'DiaHub tutorial diagnosis';
        $lines[] = 'Generated: '.now()->toDateTimeString();
        $lines[] = 'Total tutorials: '.$tutorials->count();
        $lines[] = str_repeat('=', 70);
        $lines[] = '';

        // --- 1. Level distribution -----------------------------------
        $lines[] = '1. CURRENT LEVELS';
        foreach ($tutorials->countBy('skill_level') as $level => $count) {
            $lines[] = sprintf('   %-14s %d', $level, $count);
        }
        $lines[] = '';

        // --- 2. Playlists --------------------------------------------
        $lines[] = '2. PLAYLISTS (name, videos, level the rules give the NAME alone)';
        $playlists = $tutorials->groupBy('playlist_title');

        foreach ($playlists as $name => $group) {
            $label = $name === '' || $name === null ? '(no playlist recorded)' : $name;
            $lines[] = sprintf(
                '   %-46s %4d  %s',
                mb_strimwidth($label, 0, 44, '…'),
                $group->count(),
                SkillLevelClassifier::classify((string) $name) ?? '-- no match --'
            );
        }
        $lines[] = '';

        // --- 3. Which vocabulary appears at all ----------------------
        $lines[] = '3. TERM COUNTS (how many titles+playlists contain each term)';
        foreach (self::PROBES as $probe) {
            $count = $tutorials->filter(function (Tutorial $t) use ($probe): bool {
                return str_contains(
                    mb_strtolower($t->title.' '.$t->playlist_title),
                    mb_strtolower($probe)
                );
            })->count();

            $lines[] = sprintf('   %-12s %d', $probe, $count);
        }
        $lines[] = '';

        // --- 4. Titles the rules cannot place ------------------------
        $unmatched = $tutorials->filter(
            fn (Tutorial $t): bool => SkillLevelClassifier::classify(
                (string) $t->playlist_title,
                (string) $t->title
            ) === null
        );

        $lines[] = '4. TITLES MATCHING NO RULE ('.$unmatched->count().' of '.$tutorials->count().')';
        $lines[] = '   Showing up to 40:';

        foreach ($unmatched->take(40) as $tutorial) {
            $lines[] = '   | '.$tutorial->title;
            $lines[] = '   |   playlist: '.($tutorial->playlist_title ?: '(none)');
        }
        $lines[] = '';

        // --- 5. A sample of every title, to check the encoding -------
        $lines[] = '5. FIRST 30 TITLES AS STORED (check for mangled characters)';
        foreach ($tutorials->take(30) as $tutorial) {
            $lines[] = sprintf(
                '   [%-12s] %s',
                $tutorial->skill_level,
                $tutorial->title
            );
        }
        $lines[] = '';

        // --- 6. What would change --------------------------------------
        $wouldChange = 0;
        foreach ($tutorials as $tutorial) {
            $level = SkillLevelClassifier::classify(
                (string) $tutorial->playlist_title,
                (string) $tutorial->title
            );

            if ($level !== null && $level !== $tutorial->skill_level) {
                $wouldChange++;
            }
        }

        $lines[] = '6. tutorials:classify WOULD CHANGE '.$wouldChange.' ROWS';
        $lines[] = '';

        $report = implode(PHP_EOL, $lines).PHP_EOL;

        $path = storage_path('app/tutorial-diagnosis.txt');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, $report);

        // Console summary.
        $this->newLine();
        $this->info('Total tutorials: '.$tutorials->count());

        foreach ($tutorials->countBy('skill_level') as $level => $count) {
            $this->line(sprintf('  %-14s %d', $level, $count));
        }

        $this->newLine();
        $this->line('Playlists: '.$playlists->count());
        $this->line('Titles matching no rule: '.$unmatched->count());
        $this->line('tutorials:classify would change: '.$wouldChange);
        $this->newLine();
        $this->info('Full report written to:');
        $this->line('  '.$path);
        $this->newLine();

        return self::SUCCESS;
    }
}
