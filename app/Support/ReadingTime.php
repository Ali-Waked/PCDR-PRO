<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Derived reading-time calculation.
 *
 * The value is intentionally not stored: it is computed from the actual
 * localized body text so edits can never leave a stale manual estimate.
 */
final class ReadingTime
{
    private const WORDS_PER_MINUTE = [
        'ar' => 180,
        'en' => 220,
    ];

    public static function minutes(?string $content, string $locale = 'ar'): int
    {
        $text = trim(RichText::plainText($content));
        if ($text === '') {
            return 0;
        }

        $words = preg_split('/[\s\p{P}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;
        if ($count === 0) {
            return 0;
        }

        $rate = self::WORDS_PER_MINUTE[$locale] ?? self::WORDS_PER_MINUTE['en'];

        return max(1, (int) ceil($count / $rate));
    }
}
