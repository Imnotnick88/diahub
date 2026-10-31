<?php

namespace App\Support;

use App\Models\Tutorial;
use App\Services\YouTubeService;
use Illuminate\Support\Str;
use Throwable;

/** Fills in whatever YouTube already knows about a pasted link. */
class TutorialEnricher
{
    public function __construct(private readonly YouTubeService $youtube)
    {
    }

    /**
     * Fill the blanks in a proposed set of values, without touching the library.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function enrichPayload(array $payload): array
    {
        $probe = new Tutorial($payload);

        $this->enrich($probe);

        foreach (['title', 'description', 'duration'] as $field) {
            if (filled($payload[$field] ?? null)) {
                continue;
            }

            $value = $probe->{$field};

            // enrich() falls back to a placeholder when YouTube gave it nothing.
            if (blank($value) || $value === 'Untitled tutorial') {
                continue;
            }

            $payload[$field] = $value;
        }

        return $payload;
    }

    public function enrich(Tutorial $tutorial): void
    {
        $videoId = YouTubeService::extractVideoId($tutorial->video_url);

        $tutorial->youtube_video_id = $videoId;

        if ($videoId === null || blank(config('diahub.youtube.api_key'))) {
            $tutorial->title = $tutorial->title ?: 'Untitled tutorial';

            return;
        }

        try {
            $details = $this->youtube->video($videoId);
        } catch (Throwable $e) {
            report($e);
            $tutorial->title = $tutorial->title ?: 'Untitled tutorial';

            return;
        }

        if ($details === null) {
            $tutorial->title = $tutorial->title ?: 'Untitled tutorial';

            return;
        }

        $tutorial->title = $tutorial->title ?: $details['title'];
        $tutorial->duration = $tutorial->duration ?: $details['duration'];
        $tutorial->published_at = $tutorial->published_at ?: $details['published_at'];

        if (blank($tutorial->source_channel) && filled($details['channel'])) {
            $tutorial->source_channel = $details['channel'];
            $tutorial->source_channel_url = 'https://www.youtube.com/channel/'.$details['channel_id'];
        }

        if (blank($tutorial->description)) {
            $firstLine = trim((string) Str::of($details['description'])->explode("\n")->first());

            if ($firstLine !== '' && ! Str::startsWith($firstLine, ['http', '#'])) {
                $tutorial->description = Str::limit($firstLine, 180);
            }
        }
    }
}
