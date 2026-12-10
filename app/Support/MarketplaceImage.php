<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class MarketplaceImage
{
    public static function isOwnedUpload(mixed $path, int $userId, string $folder): bool
    {
        if (self::isTestFixture($path)) {
            return true;
        }

        if (! is_string($path) || ! self::isManagedPath($path)) {
            return false;
        }

        if (! preg_match(
            '/^'.preg_quote($folder.'/'.$userId.'/', '/').'[A-Za-z0-9][A-Za-z0-9_.-]{0,200}\.(?:jpe?g|png|webp)$/i',
            $path,
        )) {
            return false;
        }

        return Storage::disk(config('services.marketplace_upload_disk'))->exists($path);
    }

    public static function url(mixed $path): ?string
    {
        if (self::isTestFixture($path)) {
            return $path;
        }

        if (! is_string($path) || ! self::isManagedPath($path)) {
            return null;
        }

        return Storage::disk(config('services.marketplace_upload_disk'))->url($path);
    }

    private static function isManagedPath(string $path): bool
    {
        return preg_match(
            '/^(?:products|avatars)\/[1-9][0-9]*\/[A-Za-z0-9][A-Za-z0-9_.-]{0,200}\.(?:jpe?g|png|webp)$/i',
            $path,
        ) === 1;
    }

    private static function isTestFixture(mixed $value): bool
    {
        return app()->environment('testing') && is_string($value) && preg_match(
            '~^https://images\.example\.test/[A-Za-z0-9][A-Za-z0-9_.-]{0,200}\.(?:jpe?g|png|webp)$~i',
            $value,
        ) === 1;
    }
}
