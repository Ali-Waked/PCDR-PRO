<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BoardTerm;
use App\Models\BoardTermTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardTermTranslation>
 */
class BoardTermTranslationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'board_term_id' => BoardTerm::factory(),
            'locale' => 'ar',
            'title' => 'دورة مجلس الإدارة النموذجية',
            'description' => 'بيانات تجريبية لدورة مجلس إدارة.',
        ];
    }
}
