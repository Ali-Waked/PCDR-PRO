<?php

declare(strict_types=1);

namespace App\Enums;

enum BoardStatus: string
{
    case draft = 'draft';
    case published = 'published';
    case archived = 'archived';

    public function label(string $locale): string
    {
        return match ($locale) {
            'en' => match ($this) {
                self::draft => 'Draft',
                self::published => 'Published',
                self::archived => 'Archived',
            },
            default => match ($this) {
                self::draft => 'مسودة',
                self::published => 'منشورة',
                self::archived => 'مؤرشفة',
            },
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
