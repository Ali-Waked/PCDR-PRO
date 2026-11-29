<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Services\AuditService;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PublishBoardMember
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
        private readonly TranslationSaver $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(BoardMember $member, array $data = []): BoardMember
    {
        if (! (bool) Arr::get($data, 'consent_obtained', $member->consent_obtained)) {
            throw new InvalidArgumentException('لا يمكن نشر العضو قبل توثيق موافقته على النشر.');
        }

        $consentDate = $data['consent_date'] ?? $member->consent_date?->toDateString();
        if ($consentDate === null || (string) $consentDate === '') {
            throw new InvalidArgumentException('لا يمكن نشر العضو دون تحديد تاريخ الموافقة.');
        }

        /** @var array<string, array<string, mixed>> $translations */
        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];

        $before = [
            'status' => (string) $member->status,
            'published_at' => $member->published_at?->toISOString(),
            'consent_obtained' => $member->consent_obtained,
            'consent_date' => $member->consent_date?->toDateString(),
        ];

        $published = DB::transaction(function () use ($member, $data, $translations, $consentDate): BoardMember {
            $attributes = [
                'status' => BoardStatus::published->value,
                'published_at' => $member->published_at ?? now(),
                'consent_obtained' => true,
                'consent_date' => (string) $consentDate,
            ];

            if (array_key_exists('consent_note', $data)) {
                $attributes['consent_note'] = $this->nullableString($data['consent_note']);
            }

            $member->fill($attributes);
            $member->save();

            if ($translations !== []) {
                $this->translations->sync(
                    $member,
                    $translations,
                    ['name', 'position_label', 'lead', 'bio', 'qualification', 'current_job', 'seo_title', 'seo_description'],
                    'board_member_id',
                    ['bio'],
                );
            }

            return $member->refresh()->load(['translations', 'photo']);
        });

        $this->audit->record('board_member.published', 'board_members', (string) $published->getKey(), $before, [
            'status' => BoardStatus::published->value,
            'published_at' => $published->published_at?->toISOString(),
            'consent_date' => $published->consent_date?->toDateString(),
        ]);
        $this->cache->flush();

        return $published;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
