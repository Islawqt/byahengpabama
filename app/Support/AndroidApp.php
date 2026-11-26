<?php

namespace App\Support;

/**
 * The Android app download (see config/services.php 'android'). Offered
 * only once the APK has been uploaded to public/downloads.
 */
class AndroidApp
{
    public static function available(): bool
    {
        return is_file(self::path());
    }

    public static function url(): string
    {
        $path = self::path();

        // The file's time in the link, so phones never keep an old copy.
        return asset(config('services.android.apk')).(is_file($path) ? '?v='.filemtime($path) : '');
    }

    /** "1.2 MB" */
    public static function size(): string
    {
        $bytes = is_file(self::path()) ? filesize(self::path()) : 0;

        return number_format(max(0.1, $bytes / 1048576), 1).' MB';
    }

    private static function path(): string
    {
        return public_path(config('services.android.apk'));
    }
}
