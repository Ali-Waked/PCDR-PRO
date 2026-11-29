<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BoardMember;
use App\Models\BoardMemberTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardMemberTranslation>
 */
class BoardMemberTranslationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'board_member_id' => BoardMember::factory(),
            'locale' => 'ar',
            'name' => 'اسم عضو المجلس 1',
            'position_label' => 'عضو مجلس إدارة',
            'lead' => 'مقدمة تجريبية لعضو مجلس إدارة.',
            'bio' => '<p>هذه بيانات تجريبية وليست سيرة ذاتية لشخص حقيقي.</p>',
            'qualification' => 'مؤهل تجريبي',
            'current_job' => 'وظيفة تجريبية',
            'seo_title' => null,
            'seo_description' => null,
        ];
    }
}
