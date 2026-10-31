<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores pictures for Diabololist profiles (FR24) and My profile. */
class ProfilePhotoStorage
{
    public const DISK = 'public';
    public const FOLDER = 'diabolo-profiles';

    /**
     * Accepted file types, shared by validation and the file input.
     *
     * @var list<string>
     */
    public const ACCEPTED_TYPES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KILOBYTES = 2048;

    /** Store an upload and return the reference to be saved. */
    public function store(UploadedFile $file, string $folder = self::FOLDER): string
    {
        return $file->store($folder, self::DISK);
    }

    /** Remove a stored picture, tolerating one that has already gone. */
    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }

    /** A URL the browser can load, or null when no picture is held. */
    public function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $url = Storage::disk(self::DISK)->url($path);

        if (config('filesystems.disks.'.self::DISK.'.driver') !== 'local') {
            return $url;
        }

        return self::relativise($url);
    }

    /** Turns a full URL from this app into a root-relative one. */
    public static function relativise(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }

    /** The accept attribute for a file input, e.g. ".jpg,.jpeg,.png". */
    public static function acceptAttribute(): string
    {
        return '.'.implode(',.', self::ACCEPTED_TYPES);
    }

    /** The validation rule matching the types accepted above. */
    public static function mimesRule(): string
    {
        return 'mimes:'.implode(',', self::ACCEPTED_TYPES);
    }
}
