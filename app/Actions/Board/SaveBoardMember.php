<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Actions\DeleteMedia;
use App\Enums\BoardPosition;
use App\Exceptions\MediaInUseException;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Models\Media;
use App\Services\AuditService;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class SaveBoardMember
{
    /** @var list<string> */
    public const SOCIAL_LINK_KEYS = ['linkedin', 'x', 'facebook', 'website'];

    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
        private readonly TranslationSaver $translations,
        private readonly DeleteMedia $deleteMedia,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(?BoardMember $member, BoardTerm $term, array $data): BoardMember
    {
        if ($member !== null && (int) $member->board_term_id !== (int) $term->getKey()) {
            throw new InvalidArgumentException('لا يمكن نقل العضو إلى فترة أخرى عبر هذا الإجراء.');
        }

        $position = $data['position'] instanceof BoardPosition
            ? $data['position']
            : BoardPosition::from((string) ($data['position'] ?? BoardPosition::member->value));

        if ($position->isChairman()) {
            $chairmanExists = BoardMember::query()
                ->forTerm($term->getKey())
                ->where('position', BoardPosition::chairman->value)
                ->when($member !== null, fn ($query) => $query->whereKeyNot($member->getKey()))
                ->exists();

            if ($chairmanExists) {
                throw new InvalidArgumentException('يوجد بالفعل رئيس لهذه الفترة.');
            }
        }

        /** @var array<string, array<string, mixed>> $translations */
        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $translations = $this->mergeLocalizedColumns($data, $translations);

        $before = $member === null ? null : $this->snapshot($member);
        $previousPhotoId = $member?->photo_media_id;

        $saved = DB::transaction(function () use ($member, $term, $data, $position, $translations): BoardMember {
            $attributes = [
                'board_term_id' => $term->getKey(),
                'position' => $position->value,
                'position_label_ar' => $data['position_label_ar'] ?? $position->label('ar'),
                'position_label_en' => $data['position_label_en'] ?? $position->label('en'),
                'photo_media_id' => $this->nullableInt($data['photo_media_id'] ?? null),
                'member_since' => $this->nullableInt($data['member_since'] ?? $data['since'] ?? null),
                'sort_order' => (int) ($data['sort_order'] ?? ($member?->sort_order ?? $this->nextSortOrder($term))),
                'social_links' => $this->normalizeSocialLinks($data['social_links'] ?? null),
                'email' => $this->nullableString($data['email'] ?? Arr::get($data, 'contact.email')),
                'phone' => $this->nullableString($data['phone'] ?? Arr::get($data, 'contact.phone')),
                'show_contact' => (bool) ($data['show_contact'] ?? false),
                'consent_obtained' => (bool) ($data['consent_obtained'] ?? false),
                'consent_date' => $this->nullableString($data['consent_date'] ?? null),
                'consent_note' => $this->nullableString($data['consent_note'] ?? null),
                'status' => (string) ($data['status'] ?? ($member?->status ?? 'draft')),
            ];

            if ($member === null) {
                $attributes['slug'] = self::uniqueSlug($this->arabicName($translations), $term->getKey());
                $attributes['created_by'] = Auth::id();
                $savedMember = BoardMember::query()->create($attributes);
            } else {
                $attributes['updated_by'] = Auth::id();
                $member->fill($attributes);
                $member->save();
                $savedMember = $member;
            }

            $existingLocales = $savedMember->translations()->pluck('locale')->all();
            foreach ($existingLocales as $locale) {
                if (! array_key_exists($locale, $translations)) {
                    $savedMember->translations()->where('locale', $locale)->delete();
                }
            }

            $this->translations->sync(
                $savedMember,
                $translations,
                ['name', 'position_label', 'lead', 'bio', 'qualification', 'current_job', 'seo_title', 'seo_description'],
                'board_member_id',
                ['bio'],
            );

            return $savedMember->refresh()->load(['translations', 'photo']);
        });

        $this->audit->record(
            $member === null ? 'board_member.created' : 'board_member.updated',
            'board_members',
            (string) $saved->getKey(),
            $before,
            $this->snapshot($saved),
        );
        $this->cache->flush();

        if ($previousPhotoId !== null && (int) $previousPhotoId !== (int) $saved->photo_media_id) {
            $previousPhoto = Media::query()->find($previousPhotoId);
            if ($previousPhoto instanceof Media) {
                try {
                    $this->deleteMedia->handle($previousPhoto);
                } catch (MediaInUseException) {
                    // Keep the file when another record still references it.
                }
            }
        }

        return $saved;
    }

    /**
     * Resolve the term inside the domain layer so controllers do not need to
     * issue model queries for form payloads.
     *
     * @param  array<string, mixed>  $data
     */
    public function handleForTerm(int $termId, array $data, ?BoardMember $member = null): BoardMember
    {
        $term = BoardTerm::query()->findOrFail($termId);

        return $this->handle($member, $term, $data);
    }

    /**
     * Generate a term-scoped, URL-safe slug from an Arabic display name.
     */
    public static function uniqueSlug(string $name, int $termId): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = Str::slug(Str::transliterate($name));
        }

        if ($base === '') {
            $base = 'board-member';
        }

        $slug = $base;
        $counter = 2;

        while (BoardMember::query()
            ->forTerm($termId)
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function arabicName(array $translations): string
    {
        $name = Arr::get($translations, 'ar.name');

        return is_string($name) && trim($name) !== '' ? trim($name) : 'عضو مجلس إدارة';
    }

    private function nextSortOrder(BoardTerm $term): int
    {
        return (int) BoardMember::query()->forTerm($term->getKey())->max('sort_order') + 1;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function mergeLocalizedColumns(array $data, array $translations): array
    {
        $fields = [
            'name' => ['name'],
            'position_label' => ['role', 'position_label'],
            'lead' => ['lead'],
            'bio' => ['body', 'bio'],
            'qualification' => ['qual', 'qualification'],
            'current_job' => ['job', 'current_job'],
            'seo_title' => ['seo_title'],
            'seo_description' => ['seo_description'],
        ];

        foreach (['ar', 'en'] as $locale) {
            $values = $translations[$locale] ?? [];

            foreach ($fields as $target => $sources) {
                if (isset($values[$target])) {
                    continue;
                }

                foreach ($sources as $source) {
                    $key = $source.'_'.$locale;
                    if (array_key_exists($key, $data) && $data[$key] !== null) {
                        $values[$target] = $data[$key];
                        break;
                    }
                }
            }

            if ($values !== []) {
                $translations[$locale] = $values;
            }
        }

        return $translations;
    }

    /**
     * Social links are stored as a stable keyed map so every consumer renders
     * the same icon/label for the same network. Legacy list payloads are
     * accepted during imports and normalized to the same shape.
     *
     * @return array<string, string>
     */
    private function normalizeSocialLinks(mixed $links): array
    {
        if (! is_array($links)) {
            return [];
        }

        /** @var array<string, string> $normalized */
        $normalized = [];

        foreach ($links as $key => $value) {
            $network = is_string($key) && in_array($key, self::SOCIAL_LINK_KEYS, true)
                ? $key
                : $this->networkFromLabel(is_array($value) ? (string) ($value['label'] ?? '') : '');

            if ($network === null) {
                continue;
            }

            $url = is_array($value) ? (string) ($value['url'] ?? '') : (string) $value;
            $url = trim($url);

            if ($url !== '' && $this->isSafeUrl($url)) {
                $normalized[$network] = $url;
            }
        }

        return $normalized;
    }

    /** @return list<string> */
    public static function socialLinkKeys(): array
    {
        return self::SOCIAL_LINK_KEYS;
    }

    private function networkFromLabel(string $label): ?string
    {
        $normalized = Str::lower(Str::slug($label));

        return match ($normalized) {
            'linkedin' => 'linkedin',
            'x', 'twitter' => 'x',
            'facebook' => 'facebook',
            'website', 'site', 'web' => 'website',
            default => null,
        };
    }

    private function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array(Str::lower((string) $parts['scheme']), ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(BoardMember $member): array
    {
        return [
            'slug' => $member->slug,
            'position' => $member->position?->value,
            'email' => $member->email,
            'phone' => $member->phone,
            'show_contact' => $member->show_contact,
            'consent_obtained' => $member->consent_obtained,
            'consent_date' => $member->consent_date?->toDateString(),
            'status' => (string) $member->status,
            'sort_order' => $member->sort_order,
        ];
    }
}
