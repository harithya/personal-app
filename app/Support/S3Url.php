<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

class S3Url
{
    public static function strip(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        if (! str_starts_with($trimmed, 'http://') && ! str_starts_with($trimmed, 'https://')) {
            return ltrim(strtok($trimmed, '?') ?: $trimmed, '/');
        }

        $path = parse_url($trimmed, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $bucket = (string) config('filesystems.disks.s3.bucket', '');
        $cleanPath = ltrim($path, '/');

        if ($bucket !== '' && str_starts_with($cleanPath, $bucket.'/')) {
            $cleanPath = substr($cleanPath, strlen($bucket) + 1);
        }

        return $cleanPath !== '' ? $cleanPath : null;
    }

    public static function sign(?string $value, int $minutes = 60): ?string
    {
        $path = self::strip($value);

        if ($path === null) {
            return null;
        }

        try {
            return Storage::disk('s3')->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (Throwable) {
            return $value;
        }
    }
}
