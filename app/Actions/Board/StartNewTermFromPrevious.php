<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Models\BoardMemberTranslation;
use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class StartNewTermFromPrevious
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
        private readonly SetCurrentBoardTerm $setCurrent,
        private readonly TranslationSaver $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $memberIds
     */
    public function handle(BoardTerm $source, array $data, array $memberIds = [], bool $copyPrivateData = false): BoardTerm
    {
        return DB::transaction(function () use ($source, $data, $memberIds, $copyPrivateData): BoardTerm {
            $termTranslations = is_array($data['translations'] ?? null)
                ? $data['translations']
                : $source->translations->mapWithKeys(fn ($translation): array => [
                    $translation->locale => Arr::only($translation->toArray(), ['title', 'description']),
                ])->all();

            $newTerm = BoardTerm::create([
                'start_year' => (int) ($data['start_year'] ?? ((int) $source->end_year + 1)),
                'end_year' => (int) ($data['end_year'] ?? ((int) $source->end_year + 4)),
                'is_current' => false,
                'description_ar' => Arr::get($data, 'description_ar', Arr::get($termTranslations, 'ar.description')),
                'description_en' => Arr::get($data, 'description_en', Arr::get($termTranslations, 'en.description')),
                'status' => (string) ($data['status'] ?? BoardStatus::draft->value),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->translations->sync($newTerm, $termTranslations, ['title', 'description'], 'board_term_id', ['description']);

            $selectedIds = array_values(array_unique(array_map('intval', $memberIds)));
            $sourceMembers = BoardMember::query()
                ->forTerm($source->getKey())
                ->whereIn('id', $selectedIds)
                ->with('translations')
                ->ordered()
                ->get();

            foreach ($sourceMembers as $index => $sourceMember) {
                $newMember = BoardMember::create([
                    'board_term_id' => $newTerm->getKey(),
                    'slug' => SaveBoardMember::uniqueSlug($this->arabicName($sourceMember), $newTerm->getKey()),
                    'position' => $sourceMember->position,
                    'position_label_ar' => $sourceMember->position_label_ar,
                    'position_label_en' => $sourceMember->position_label_en,
                    'photo_media_id' => $copyPrivateData ? $sourceMember->photo_media_id : null,
                    'member_since' => $sourceMember->member_since,
                    'sort_order' => $index,
                    'social_links' => $copyPrivateData ? $sourceMember->social_links : null,
                    'email' => $copyPrivateData ? $sourceMember->email : null,
                    'phone' => $copyPrivateData ? $sourceMember->phone : null,
                    'show_contact' => $copyPrivateData ? $sourceMember->show_contact : false,
                    'consent_obtained' => false,
                    'consent_date' => null,
                    'consent_note' => $copyPrivateData ? $sourceMember->consent_note : null,
                    'status' => BoardStatus::draft->value,
                    'published_at' => null,
                    ...$sourceMember->only([
                        'lead_ar', 'lead_en', 'bio_ar', 'bio_en',
                        'qualification_ar', 'qualification_en',
                        'current_job_ar', 'current_job_en',
                        'seo_title_ar', 'seo_title_en',
                        'seo_description_ar', 'seo_description_en',
                    ]),
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                foreach ($sourceMember->translations as $translation) {
                    BoardMemberTranslation::create([
                        ...Arr::only($translation->toArray(), [
                            'locale', 'name', 'position_label', 'lead', 'bio',
                            'qualification', 'current_job', 'seo_title', 'seo_description',
                        ]),
                        'board_member_id' => $newMember->getKey(),
                    ]);
                }
            }

            if ((bool) ($data['is_current'] ?? false)) {
                $newTerm = $this->setCurrent->handle($newTerm);
            }

            $this->audit->record('board_term.started_from_previous', 'board_terms', (string) $newTerm->getKey(), [
                'source_term_id' => $source->getKey(),
            ], [
                'source_term_id' => $source->getKey(),
                'copied_member_ids' => $sourceMembers->pluck('id')->all(),
                'copied_private_data' => $copyPrivateData,
            ]);
            $this->cache->flush();

            return $newTerm->refresh()->load('translations');
        });
    }

    private function arabicName(BoardMember $member): string
    {
        $name = $member->translate('ar')?->getAttribute('name');

        return is_string($name) && $name !== '' ? $name : 'اسم عضو المجلس';
    }
}
