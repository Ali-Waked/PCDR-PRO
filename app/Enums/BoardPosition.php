<?php

declare(strict_types=1);

namespace App\Enums;

enum BoardPosition: string
{
    case chairman = 'chairman';
    case vice_chairman = 'vice_chairman';
    case secretary = 'secretary';
    case deputy_secretary = 'deputy_secretary';
    case treasurer = 'treasurer';
    case deputy_treasurer = 'deputy_treasurer';
    case member = 'member';

    public function label(string $locale): string
    {
        return match ($locale) {
            'en' => match ($this) {
                self::chairman => 'Chairman',
                self::vice_chairman => 'Vice chairman',
                self::secretary => 'Secretary',
                self::deputy_secretary => 'Deputy secretary',
                self::treasurer => 'Treasurer',
                self::deputy_treasurer => 'Deputy treasurer',
                self::member => 'Board member',
            },
            default => match ($this) {
                self::chairman => 'رئيس مجلس الإدارة',
                self::vice_chairman => 'نائب رئيس المجلس',
                self::secretary => 'أمين سر المجلس',
                self::deputy_secretary => 'نائب أمين سر المجلس',
                self::treasurer => 'أمين الصندوق',
                self::deputy_treasurer => 'نائب أمين الصندوق',
                self::member => 'عضو مجلس إدارة',
            },
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::chairman => 0,
            self::vice_chairman => 1,
            self::secretary => 2,
            self::deputy_secretary => 3,
            self::treasurer => 4,
            self::deputy_treasurer => 5,
            self::member => 6,
        };
    }

    public function isChairman(): bool
    {
        return $this === self::chairman;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
