<?php

declare(strict_types=1);

namespace App\Http\Resources\Board;

use App\Enums\BoardPosition;
use App\Models\BoardMember;
use App\Models\Media;
use App\Support\MediaUrl;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BoardMember */
final class BoardMemberPublicResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var BoardMember $member */
        $member = $this->resource;
        $locale = (string) ($request->route('locale') ?? app()->getLocale());
        $nameAr = $this->translationValue($member, 'name', 'ar');
        $nameEn = $this->translationValue($member, 'name', 'en');
        $position = $member->position;
        $photo = $member->photo;
        $showContact = (bool) $member->show_contact;

        $payload = [
            'id' => $member->getKey(),
            'term_id' => $member->board_term_id,
            'name' => $this->translationValue($member, 'name', $locale) ?? $nameAr ?? $nameEn ?? '',
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'role' => $this->translationValue($member, 'position_label', $locale)
                ?? ($position instanceof BoardPosition ? $position->label($locale) : null),
            'position' => $position?->value ?? BoardPosition::member->value,
            'photo' => $photo instanceof Media ? $this->photo($photo, $locale) : null,
            'lead' => $this->translationValue($member, 'lead', $locale) ?? $this->localizedColumn($member, 'lead', $locale),
            'body' => RichText::clean(
                $this->translationValue($member, 'bio', $locale) ?? $this->localizedColumn($member, 'bio', $locale),
                $locale,
            ),
            'qual' => $this->translationValue($member, 'qualification', $locale)
                ?? $this->localizedColumn($member, 'qualification', $locale),
            'job' => $this->translationValue($member, 'current_job', $locale)
                ?? $this->localizedColumn($member, 'current_job', $locale),
            'since' => $member->member_since,
            'chair' => $position instanceof BoardPosition && $position->isChairman(),
            'social_links' => $this->socialLinks($member),
        ];

        // Consent, visibility flags and notes are administrative data and must
        // never leak into the public payload. Contact details are opt-in only.
        if ($showContact) {
            $payload['contact'] = array_filter([
                'email' => $member->email,
                'phone' => $member->phone,
            ], static fn (mixed $value): bool => is_string($value) && $value !== '');
        }

        return $payload;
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

    private function localizedColumn(BoardMember $member, string $field, string $locale): ?string
    {
        $value = $member->getAttribute("{$field}_{$locale}");

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The shared media table stores one original file per record. All keys are
     * resolved through MediaUrl so private assets keep their signed URLs.
     *
     * @return array<string, string>
     */
    private function photo(Media $media, string $locale): array
    {
        $url = MediaUrl::for($media, $locale);

        return [
            'card' => $url,
            'featured' => $url,
            'thumb' => $url,
            'original' => $url,
        ];
    }
}
