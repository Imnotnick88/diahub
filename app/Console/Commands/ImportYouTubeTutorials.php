<?php

namespace App\Console\Commands;

use App\Models\Tutorial;
use App\Services\YouTubeService;
use App\Support\SkillLevelClassifier;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/** Populates the Tutorial Hub from a YouTube channel's playlists. */
class ImportYouTubeTutorials extends Command
{
    protected $signature = 'tutorials:import-youtube
        {--channel= : Channel handle, defaults to the one in config}
        {--playlist= : Import only the playlist whose title contains this text}
        {--limit= : Stop after this many videos}
        {--replace-seeded : Delete placeholder tutorials that have no video attached}
        {--dry-run : Show what would be imported without writing anything}';

    protected $description = 'Import tutorials from a YouTube channel\'s playlists into the Tutorial Hub';

    /** Infer a skill level from a playlist title and, where available, the video title. */
    public static function guessLevel(string $playlistTitle, string $videoTitle = ''): string
    {
        return SkillLevelClassifier::classifyOrDefault($playlistTitle, $videoTitle);
    }

    /** Reduce a YouTube description to a short summary line. */
    public static function summarise(string $description): ?string
    {
        $firstLine = trim((string) Str::of($description)->explode("\n")->first());

        // Skip lines that are only a URL or only hashtags.
        if ($firstLine === '' || Str::startsWith($firstLine, 'http') || Str::startsWith($firstLine, '#')) {
            return null;
        }

        return Str::limit($firstLine, 180);
    }

    public function handle(YouTubeService $youtube): int
    {
        $handle = $this->option('channel') ?: config('diahub.youtube.channel_handle');
        $dryRun = (bool) $this->option('dry-run');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $filter = $this->option('playlist');

        if (blank($handle)) {
            $this->error('No channel given. Pass --channel=@name or set YOUTUBE_CHANNEL_HANDLE in .env.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->line($dryRun ? 'DRY RUN - nothing will be written.' : 'Importing tutorials from YouTube.');
        $this->newLine();

        if ($this->option('replace-seeded')) {
            // Only rows with no video (the old placeholder seed data).
            $placeholders = Tutorial::query()
                ->whereNull('youtube_video_id')
                ->where(fn ($q) => $q->whereNull('video_url')->orWhere('video_url', ''))
                ->get();

            if ($placeholders->isEmpty()) {
                $this->line('No placeholder tutorials to remove.');
            } else {
                $this->line('Placeholder tutorials with no video attached:');

                foreach ($placeholders as $placeholder) {
                    $this->line('  - '.$placeholder->title);
                }

                if ($dryRun) {
                    $this->warn('Dry run: these would be deleted.');
                } elseif ($this->confirm('Delete these '.$placeholders->count().' entries?', true)) {
                    Tutorial::query()->whereKey($placeholders->modelKeys())->delete();
                    $this->info('Removed '.$placeholders->count().' placeholder tutorials.');
                } else {
                    $this->line('Left them in place.');
                }
            }

            $this->newLine();
        }

        try {
            $channel = $youtube->resolveChannel($handle);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $channel) {
            $this->error('Channel "'.$handle.'" was not found.');

            return self::FAILURE;
        }

        $channelUrl = 'https://www.youtube.com/'.Str::start(ltrim($handle, '@'), '@');
        $this->info('Channel: '.$channel['title']);

        try {
            $playlists = $youtube->playlists($channel['id']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($filter) {
            $playlists = array_values(array_filter(
                $playlists,
                fn (array $p): bool => Str::contains($p['title'], $filter, ignoreCase: true)
            ));
        }

        if ($playlists === []) {
            $this->warn('No playlists found on that channel.');

            return self::SUCCESS;
        }

        $this->line('Playlists found: '.count($playlists));
        $this->newLine();

        $rows = [];
        $created = 0;
        $updated = 0;
        $seen = 0;

        foreach ($playlists as $playlist) {
            try {
                $videos = $youtube->playlistVideos($playlist['id']);
            } catch (Throwable $e) {
                $this->warn('Skipped "'.$playlist['title'].'": '.$e->getMessage());

                continue;
            }

            if ($videos === []) {
                continue;
            }

            $durations = [];

            try {
                $durations = $youtube->durations(array_column($videos, 'video_id'));
            } catch (Throwable $e) {
                $this->warn('Durations unavailable for "'.$playlist['title'].'".');
            }

            $playlistCreated = 0;
            $playlistUpdated = 0;
            $levelTally = [];

            foreach ($videos as $video) {
                if ($limit !== null && $seen >= $limit) {
                    break 2;
                }

                $seen++;

                $tutorial = Tutorial::firstOrNew(['youtube_video_id' => $video['video_id']]);
                $isNew = ! $tutorial->exists;

                $tutorial->fill([
                    'title' => $video['title'],
                    'video_url' => 'https://www.youtube.com/watch?v='.$video['video_id'],
                    'youtube_playlist_id' => $playlist['id'],
                    'playlist_title' => $playlist['title'],
                    'source_channel' => $channel['title'],
                    'source_channel_url' => $channelUrl,
                    'duration' => $durations[$video['video_id']] ?? $tutorial->duration,
                    'published_at' => $video['published_at'],
                ]);

                if ($description = self::summarise($video['description'])) {
                    $tutorial->description = $description;
                }

                // The skill level is only guessed when the tutorial is first imported.
                $level = self::guessLevel($playlist['title'], $video['title']);

                if ($isNew) {
                    $tutorial->skill_level = $level;
                }

                $levelTally[$level] = ($levelTally[$level] ?? 0) + 1;

                if (! $dryRun) {
                    $tutorial->save();
                }

                $isNew ? $playlistCreated++ : $playlistUpdated++;
            }

            $created += $playlistCreated;
            $updated += $playlistUpdated;

            // A playlist may mix levels, so report the mix.
            arsort($levelTally);

            $levelSummary = implode(', ', array_map(
                fn (string $l, int $n): string => $l.' '.$n,
                array_keys($levelTally),
                array_values($levelTally)
            ));

            $rows[] = [
                Str::limit($playlist['title'], 36),
                $levelSummary,
                $playlistCreated,
                $playlistUpdated,
            ];
        }

        $this->table(['Playlist', 'Levels guessed', 'New', 'Updated'], $rows);

        $this->newLine();

        if ($dryRun) {
            $this->info('Dry run complete. '.$created.' would be added, '.$updated.' would be refreshed.');
            $this->line('Run it again without --dry-run to write them.');
        } else {
            $this->info('Done. '.$created.' tutorials added, '.$updated.' refreshed.');
            $this->line('Levels are a guess from the playlist name. Correct any wrong ones');
            $this->line('with the Edit button, and a future import will not overwrite them.');
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
