<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContentSlugRedirect;
use Illuminate\Support\Facades\DB;

/**
 * Stores permanent redirects when a published content URL changes.
 *
 * Paths are stored relative to the site root (for example
 * `ar/news/gaza-relief-campaign`) so the same history works for every locale
 * and configured domain. Chains are collapsed to the current canonical target
 * and the history never points at a different content record.
 */
final class SlugHistoryService
{
    public function __construct(private readonly SlugService $slugs) {}

    /**
     * Record a 301 from the old public path to the current canonical path.
     *
     * @param  array<string, string>  $oldSlugs  locale => previous slug
     * @param  array<string, string>  $newSlugs  locale => current slug
     */
    public function remember(
        string $contentType,
        int|string $contentId,
        string $pathPrefix,
        array $oldSlugs,
        array $newSlugs,
    ): void {
        foreach ($oldSlugs as $locale => $oldSlug) {
            $oldSlug = $this->slugs->normalize((string) $oldSlug);
            $newSlug = $this->slugs->normalize((string) ($newSlugs[$locale] ?? ''));

            if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
                continue;
            }

            $oldPath = $this->path((string) $locale, $pathPrefix, $oldSlug);
            $newPath = $this->path((string) $locale, $pathPrefix, $newSlug);

            DB::transaction(function () use ($contentType, $contentId, $locale, $oldPath, $newPath): void {
                // Reverting back to an older URL: the reverse redirect would
                // create a loop, so drop it before recording the new one.
                ContentSlugRedirect::query()
                    ->where('path', $newPath)
                    ->where('content_type', $contentType)
                    ->where('content_id', (string) $contentId)
                    ->delete();

                // Never hijack an old URL that belongs to a different record.
                $existing = ContentSlugRedirect::query()->where('path', $oldPath)->first();
                if ($existing !== null
                    && ($existing->content_type !== $contentType || (string) $existing->content_id !== (string) $contentId)) {
                    return;
                }

                // Collapse chains: anything that pointed at the old path now
                // points straight at the current canonical target.
                ContentSlugRedirect::query()
                    ->where('target_path', $oldPath)
                    ->where('content_type', $contentType)
                    ->where('content_id', (string) $contentId)
                    ->update(['target_path' => $newPath]);

                ContentSlugRedirect::query()->updateOrCreate(
                    ['path' => $oldPath],
                    [
                        'content_type' => $contentType,
                        'content_id' => (string) $contentId,
                        'locale' => (string) $locale,
                        'target_path' => $newPath,
                        'status_code' => 301,
                    ],
                );
            });
        }
    }

    private function path(string $locale, string $prefix, string $slug): string
    {
        return trim($locale.'/'.$prefix.'/'.$slug, '/');
    }
}
