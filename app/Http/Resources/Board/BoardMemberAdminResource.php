<?php

declare(strict_types=1);

namespace App\Http\Resources\Board;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Models\Media;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BoardMember */
final class BoardMemberAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var BoardMember $member */
        $member = $this->resource;
        $locale = (string) ($request->route('locale') ?? app()->getLocale());
        $position = $member->position;
        $photo = $member->photo;

        return [
            'id' => $member->getKey(),
            'term_id' => $member->board_term_id,
            'term' => $member->relationLoaded('term')
                ? BoardTermResource::make($member->term)->resolve()
                : null,
            'slug' => $member->slug,
            'name' => $this->translationValue($member, 'name', $locale),
            'name_ar' => $this->translationValue($member, 'name', 'ar'),
            'name_en' => $this->translationValue($member, 'name', 'en'),
            'role' => $this->translationValue($member, 'position_label', $locale),
            'position' => $position?->value ?? BoardPosition::member->value,
            'position_label' => $position instanceof BoardPosition ? $position->label($locale) : null,
            'chair' => $position instanceof BoardPosition && $position->isChairman(),
            'photo' => $photo instanceof Media ? [
                'id' => $photo->getKey(),
                'url' => MediaUrl::for($photo, $locale),
                'alt' => $photo->t('alt_text', $locale),
            ] : null,
            'photo_media_id' => $member->photo_media_id,
            'lead' => $this->translationValue($member, 'lead', $locale),
            'body' => $this->translationValue($member, 'bio', $locale),
            'qual' => $this->translationValue($member, 'qualification', $locale),
            'job' => $this->translationValue($member, 'current_job', $locale),
            'since' => $member->member_since,
            'sort_order' => $member->sort_order,
            'social_links' => $this->socialLinks($member),
            'email' => $member->email,
            'phone' => $member->phone,
            'show_contact' => (bool) $member->show_contact,
            'consent_obtained' => (bool) $member->consent_obtained,
            'consent_date' => $member->consent_date?->toDateString(),
            'consent_note' => $member->consent_note,
            'status' => (string) $member->status,
            'status_label' => BoardStatus::tryFrom((string) $member->status)?->label($locale) ?? (string) $member->status,
            'published_at' => $member->published_at?->toISOString(),
            'translations' => $member->relationLoaded('translations')
                ? $member->translations->map(fn ($translation): array => [
                    'locale' => $translation->locale,
                    'name' => $translation->name,
                    'position_label' => $translation->position_label,
                    'lead' => $translation->lead,
                    'bio' => $translation->bio,
                    'qualification' => $translation->qualification,
                    'current_job' => $translation->current_job,
                    'seo_title' => $translation->seo_title,
                    'seo_description' => $translation->seo_description,
                ])->values()->all()
                : [],
            'created_by' => $member->created_by,
            'updated_by' => $member->updated_by,
            'deleted_at' => $member->deleted_at?->toISOString(),
            'updated_at' => $member->updated_at?->toISOString(),
        ];
    }

    /** @return array<string, string> */
    private function socialLinks(BoardMember $member): array
    {
        $links = is_array($member->social_links) ? $member->social_links : [];
        $normalized = [];

        foreach (['linkedin', 'x', 'facebook', 'website'] as $network) {
            $value = $links[$network] ?? null;

            if (is_string($value) && $value !== '') {
                $normalized[$network] = $value;
            }
        }

        return $normalized;
    }

    private function translationValue(BoardMember $member, string $field, string $locale): ?string
    {
        $translation = $member->translate($locale);
        $value = $translation?->getAttribute($field);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
