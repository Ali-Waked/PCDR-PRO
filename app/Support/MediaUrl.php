<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Public URL resolution for media records.
 *
 * Private-disk files live behind the signed public download route. Emitting an
 * unsigned route would render a broken image, so the signature is created here
 * at serialization time rather than being deferred to the browser.
 */
final class MediaUrl
{
    public static function for(Media $media, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($media->is_restricted || $media->disk === config('website.uploads.private_disk')) {
            return URL::temporarySignedRoute('public.media.download', now()->addHour(), [
                'locale' => $locale,
                'uuid' => $media->uuid,
            ]);
        }

        return Storage::disk($media->disk)->url($media->path);
    }
}
