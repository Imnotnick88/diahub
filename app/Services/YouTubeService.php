<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Thin wrapper around the YouTube Data API v3. */
class YouTubeService
{
    private const BASE = 'https://www.googleapis.com/youtube/v3';

    public function __construct(private readonly ?string $apiKey = null)
    {
    }

    private function key(): string
    {
        $key = $this->apiKey ?: config('diahub.youtube.api_key');

        if (blank($key)) {
            throw new RuntimeException('YOUTUBE_API_KEY is not set in your .env file.');
        }

        return $key;
    }

    private function client(): PendingRequest
    {
        return Http::timeout(20)->retry(2, 500)->acceptJson();
    }

    /**
     * Perform one API call and return the decoded body.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $endpoint, array $query): array
    {
        $response = $this->client()->get(self::BASE.'/'.$endpoint, $query + ['key' => $this->key()]);

        if ($response->failed()) {
            $reason = $response->json('error.message') ?? $response->status();

            throw new RuntimeException('YouTube API error on '.$endpoint.': '.$reason);
        }

        return $response->json() ?? [];
    }

    /**
     * Walk every page of a paginated endpoint.
     *
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    private function getAllPages(string $endpoint, array $query): array
    {
        $items = [];
        $pageToken = null;

        do {
            $page = $this->get($endpoint, $query + array_filter(['pageToken' => $pageToken]));

            foreach ($page['items'] ?? [] as $item) {
                $items[] = $item;
            }

            $pageToken = $page['nextPageToken'] ?? null;
        } while ($pageToken !== null);

        return $items;
    }

    /**
     * Resolve a channel handle such as "@diaboloclassroom" to its ID.
     *
     * @return array{id: string, title: string}|null
     */
    public function resolveChannel(string $handle): ?array
    {
        $handle = ltrim(trim($handle), '@');

        $response = $this->get('channels', [
            'part' => 'snippet',
            'forHandle' => '@'.$handle,
        ]);

        $channel = $response['items'][0] ?? null;

        if (! $channel) {
            return null;
        }

        return [
            'id' => $channel['id'],
            'title' => $channel['snippet']['title'] ?? $handle,
        ];
    }

    /**
     * Every public playlist belonging to a channel.
     *
     * @return array<int, array{id: string, title: string, count: int}>
     */
    public function playlists(string $channelId): array
    {
        $items = $this->getAllPages('playlists', [
            'part' => 'snippet,contentDetails',
            'channelId' => $channelId,
            'maxResults' => 50,
        ]);

        return array_map(fn (array $item): array => [
            'id' => $item['id'],
            'title' => $item['snippet']['title'] ?? 'Untitled playlist',
            'count' => (int) ($item['contentDetails']['itemCount'] ?? 0),
        ], $items);
    }

    /**
     * Every video in a playlist, in playlist order.
     *
     * @return array<int, array{video_id: string, title: string, description: string, published_at: string|null}>
     */
    public function playlistVideos(string $playlistId): array
    {
        $items = $this->getAllPages('playlistItems', [
            'part' => 'snippet,contentDetails',
            'playlistId' => $playlistId,
            'maxResults' => 50,
        ]);

        $videos = [];

        foreach ($items as $item) {
            $videoId = $item['contentDetails']['videoId'] ?? null;
            $title = $item['snippet']['title'] ?? '';

            if (blank($videoId) || in_array($title, ['Private video', 'Deleted video'], true)) {
                continue;
            }

            $videos[] = [
                'video_id' => $videoId,
                'title' => $title,
                'description' => $item['snippet']['description'] ?? '',
                'published_at' => $item['contentDetails']['videoPublishedAt'] ?? null,
            ];
        }

        return $videos;
    }

    /**
     * Full details for a batch of video IDs.
     *
     * @param  array<int, string>  $videoIds
     * @return array<string, array{title: string, duration: string, channel: string, channel_id: string, description: string, published_at: string|null}>
     */
    public function videoDetails(array $videoIds): array
    {
        $details = [];

        // The videos endpoint accepts up to 50 IDs per call.
        foreach (array_chunk($videoIds, 50) as $chunk) {
            $response = $this->get('videos', [
                'part' => 'snippet,contentDetails',
                'id' => implode(',', $chunk),
                'maxResults' => 50,
            ]);

            foreach ($response['items'] ?? [] as $item) {
                $details[$item['id']] = [
                    'title' => $item['snippet']['title'] ?? '',
                    'duration' => self::formatDuration($item['contentDetails']['duration'] ?? ''),
                    'channel' => $item['snippet']['channelTitle'] ?? '',
                    'channel_id' => $item['snippet']['channelId'] ?? '',
                    'description' => $item['snippet']['description'] ?? '',
                    'published_at' => $item['snippet']['publishedAt'] ?? null,
                ];
            }
        }

        return $details;
    }

    /**
     * Details for a single video, or null if it does not exist.
     *
     * @return array{title: string, duration: string, channel: string, channel_id: string, description: string, published_at: string|null}|null
     */
    public function video(string $videoId): ?array
    {
        return $this->videoDetails([$videoId])[$videoId] ?? null;
    }

    /**
     * Durations for a batch of video IDs, as "m:ss" strings.
     *
     * @param  array<int, string>  $videoIds
     * @return array<string, string> video ID => duration
     */
    public function durations(array $videoIds): array
    {
        return array_map(
            fn (array $d): string => $d['duration'],
            $this->videoDetails($videoIds)
        );
    }

    /** Pull the video ID out of any of the YouTube URL shapes. */
    public static function extractVideoId(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $pattern = '%(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})%i';

        return preg_match($pattern, $url, $m) === 1 ? $m[1] : null;
    }

    /** Convert an ISO 8601 duration such as PT6M42S into "6:42". */
    public static function formatDuration(string $iso): string
    {
        if (preg_match('/^P(?:([\d.]+)D)?T?(?:([\d.]+)H)?(?:([\d.]+)M)?(?:([\d.]+)S)?$/i', $iso, $m) !== 1) {
            return '';
        }

        $hours = (int) ($m[2] ?? 0) + ((int) ($m[1] ?? 0) * 24);
        $minutes = (int) ($m[3] ?? 0);
        $seconds = (int) ($m[4] ?? 0);

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%d:%02d', $minutes, $seconds);
    }
}
