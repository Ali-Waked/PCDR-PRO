<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardMember>
 */
class BoardMemberFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'board_term_id' => BoardTerm::factory(),
            'slug' => 'sample-board-member-'.fake()->unique()->numberBetween(1, 100000),
            'position' => BoardPosition::member->value,
            'position_label_ar' => BoardPosition::member->label('ar'),
            'position_label_en' => BoardPosition::member->label('en'),
            'photo_media_id' => null,
            'member_since' => null,
            'sort_order' => fake()->numberBetween(0, 20),
            'social_links' => null,
            'email' => null,
            'phone' => null,
            'show_contact' => false,
            'consent_obtained' => false,
            'consent_date' => null,
            'consent_note' => null,
            'status' => BoardStatus::draft->value,
            'published_at' => null,
            'lead_ar' => 'مقدمة تجريبية لعضو مجلس إدارة.',
            'lead_en' => 'Sample board member introduction.',
            'bio_ar' => 'هذه سيرة ذاتية تجريبية لعضو مجلس إدارة.',
            'bio_en' => 'This is a sample biography for a board member.',
            'qualification_ar' => 'مؤهل تجريبي',
            'qualification_en' => 'Sample qualification',
            'current_job_ar' => 'وظيفة تجريبية',
            'current_job_en' => 'Sample job',
            'seo_title_ar' => null,
            'seo_title_en' => null,
            'seo_description_ar' => null,
            'seo_description_en' => null,
        ];
    }

    public function chairman(): static
    {
        return $this->state(fn (): array => [
            'position' => BoardPosition::chairman->value,
            'position_label_ar' => BoardPosition::chairman->label('ar'),
            'position_label_en' => BoardPosition::chairman->label('en'),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => BoardStatus::published->value,
            'consent_obtained' => true,
            'consent_date' => now()->toDateString(),
            'published_at' => now(),
        ]);
    }
}
