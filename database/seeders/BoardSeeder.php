<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo-only board content. Every name and biography is explicitly marked as
 * sample data; no real officeholder is ever seeded by this class.
 */
final class BoardSeeder extends Seeder
{
    public function run(TranslationSaver $translations, BoardCache $cache): void
    {
        DB::transaction(function () use ($translations): void {
            BoardTerm::query()->where('is_current', true)->update(['is_current' => false]);

            $current = BoardTerm::query()->firstOrCreate(
                ['start_year' => 2026, 'end_year' => 2029],
                [
                    'is_current' => true,
                    'status' => BoardStatus::published->value,
                    'sort_order' => 0,
                ],
            );
            $current->forceFill([
                'is_current' => true,
                'status' => BoardStatus::published->value,
                'sort_order' => 0,
            ])->save();

            $translations->sync($current, [
                'ar' => [
                    'title' => 'الدورة الحالية 2026-2029 (بيانات تجريبية)',
                    'description' => 'دورة تجريبية لعرض مجلس الإدارة. الأسماء والسير بيانات توضيحية وليست شخصيات حقيقية.',
                ],
                'en' => [
                    'title' => 'Current term 2026-2029 (sample data)',
                    'description' => 'A sample term for the board page. All names and biographies are illustrative only.',
                ],
            ], ['title', 'description'], 'board_term_id', ['description']);

            $previous = BoardTerm::query()->firstOrCreate(
                ['start_year' => 2023, 'end_year' => 2026],
                [
                    'is_current' => false,
                    'status' => BoardStatus::archived->value,
                    'sort_order' => 1,
                ],
            );
            $previous->forceFill([
                'is_current' => false,
                'status' => BoardStatus::archived->value,
                'sort_order' => 1,
            ])->save();

            $translations->sync($previous, [
                'ar' => [
                    'title' => 'الدورة السابقة 2023-2026 (بيانات تجريبية)',
                    'description' => 'دورة تجريبية سابقة لعرض محول الدورات. لم تُستخدم أسماء حقيقية.',
                ],
                'en' => [
                    'title' => 'Previous term 2023-2026 (sample data)',
                    'description' => 'A sample previous term for the term switcher. No real names were used.',
                ],
            ], ['title', 'description'], 'board_term_id', ['description']);

            foreach ($this->currentMembers() as $index => $member) {
                $this->seedMember($current, $member, $index, $translations);
            }

            foreach ($this->previousMembers() as $index => $member) {
                $this->seedMember($previous, $member, $index, $translations);
            }
        });

        $cache->flush();
    }

    /**
     * @param  array{slug: string, position: BoardPosition, name_ar: string, name_en: string}  $data
     */
    private function seedMember(
        BoardTerm $term,
        array $data,
        int $sortOrder,
        TranslationSaver $translations,
    ): void {
        $position = $data['position'];
        $leadAr = 'مقدمة تجريبية لعضو مجلس الإدارة. هذه بيانات توضيحية وليست سيرة لشخص حقيقي.';
        $leadEn = 'Sample board member introduction. This is illustrative data, not a real biography.';
        $bioAr = '<p>هذه سيرة ذاتية تجريبية مخصصة لعرض واجهة مجلس الإدارة فقط. لا تمثل أي شخص حقيقي أو عضو معتمد.</p>';
        $bioEn = '<p>This sample biography exists only to demonstrate the board interface. It does not represent a real person or an approved member.</p>';

        $member = BoardMember::query()->firstOrNew([
            'board_term_id' => $term->getKey(),
            'slug' => $data['slug'],
        ]);

        $member->fill([
            'position' => $position->value,
            'position_label_ar' => $position->label('ar'),
            'position_label_en' => $position->label('en'),
            'photo_media_id' => null,
            'member_since' => (int) $term->start_year,
            'sort_order' => $sortOrder,
            'social_links' => null,
            'email' => null,
            'phone' => null,
            'show_contact' => false,
            'consent_obtained' => true,
            'consent_date' => now()->toDateString(),
            'consent_note' => 'بيانات تجريبية للعرض فقط.',
            'status' => BoardStatus::published->value,
            'published_at' => now(),
            'lead_ar' => $leadAr,
            'lead_en' => $leadEn,
            'bio_ar' => $bioAr,
            'bio_en' => $bioEn,
            'qualification_ar' => 'مؤهل تجريبي للعرض',
            'qualification_en' => 'Sample qualification',
            'current_job_ar' => 'وظيفة تجريبية للعرض',
            'current_job_en' => 'Sample job',
            'seo_title_ar' => null,
            'seo_title_en' => null,
            'seo_description_ar' => null,
            'seo_description_en' => null,
        ])->save();

        $translations->sync($member, [
            'ar' => [
                'name' => $data['name_ar'],
                'position_label' => $position->label('ar'),
                'lead' => $leadAr,
                'bio' => $bioAr,
                'qualification' => 'مؤهل تجريبي للعرض',
                'current_job' => 'وظيفة تجريبية للعرض',
            ],
            'en' => [
                'name' => $data['name_en'],
                'position_label' => $position->label('en'),
                'lead' => $leadEn,
                'bio' => $bioEn,
                'qualification' => 'Sample qualification',
                'current_job' => 'Sample job',
            ],
        ], ['name', 'position_label', 'lead', 'bio', 'qualification', 'current_job'], 'board_member_id', ['bio']);
    }

    /** @return list<array{slug: string, position: BoardPosition, name_ar: string, name_en: string}> */
    private function currentMembers(): array
    {
        return [
            [
                'slug' => 'sample-chairman-2026',
                'position' => BoardPosition::chairman,
                'name_ar' => 'اسم رئيس المجلس التجريبي',
                'name_en' => 'Sample board chairman',
            ],
            [
                'slug' => 'sample-vice-chairman-2026',
                'position' => BoardPosition::vice_chairman,
                'name_ar' => 'اسم نائب الرئيس التجريبي',
                'name_en' => 'Sample vice chairman',
            ],
            [
                'slug' => 'sample-secretary-2026',
                'position' => BoardPosition::secretary,
                'name_ar' => 'اسم أمين السر التجريبي',
                'name_en' => 'Sample secretary',
            ],
            [
                'slug' => 'sample-deputy-secretary-2026',
                'position' => BoardPosition::deputy_secretary,
                'name_ar' => 'اسم نائب أمين السر التجريبي',
                'name_en' => 'Sample deputy secretary',
            ],
            [
                'slug' => 'sample-treasurer-2026',
                'position' => BoardPosition::treasurer,
                'name_ar' => 'اسم أمين الصندوق التجريبي',
                'name_en' => 'Sample treasurer',
            ],
            [
                'slug' => 'sample-deputy-treasurer-2026',
                'position' => BoardPosition::deputy_treasurer,
                'name_ar' => 'اسم نائب أمين الصندوق التجريبي',
                'name_en' => 'Sample deputy treasurer',
            ],
            [
                'slug' => 'sample-member-1-2026',
                'position' => BoardPosition::member,
                'name_ar' => 'اسم عضو المجلس التجريبي 1',
                'name_en' => 'Sample board member 1',
            ],
            [
                'slug' => 'sample-member-2-2026',
                'position' => BoardPosition::member,
                'name_ar' => 'اسم عضو المجلس التجريبي 2',
                'name_en' => 'Sample board member 2',
            ],
        ];
    }

    /** @return list<array{slug: string, position: BoardPosition, name_ar: string, name_en: string}> */
    private function previousMembers(): array
    {
        return [
            [
                'slug' => 'sample-chairman-2023',
                'position' => BoardPosition::chairman,
                'name_ar' => 'اسم رئيس الدورة السابقة التجريبي',
                'name_en' => 'Sample previous-term chairman',
            ],
        ];
    }
}
