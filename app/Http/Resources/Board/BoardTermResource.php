<?php

declare(strict_types=1);

namespace App\Http\Resources\Board;

use App\Enums\BoardStatus;
use App\Models\BoardTerm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BoardTerm */
final class BoardTermResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var BoardTerm $term */
        $term = $this->resource;
        $locale = (string) ($request->route('locale') ?? app()->getLocale());
        $membersCount = $term->members_count ?? null;

        return [
            'id' => $term->getKey(),
            'start_year' => $term->start_year,
            'end_year' => $term->end_year,
            'title' => $term->t('title', $locale) ?? "{$term->start_year}-{$term->end_year}",
            'title_ar' => $term->t('title', 'ar'),
            'title_en' => $term->t('title', 'en'),
            'description' => $term->t('description', $locale) ?? $this->localizedColumn($term, 'description', $locale),
            'description_ar' => $term->description_ar,
            'description_en' => $term->description_en,
            'is_current' => (bool) $term->is_current,
            'status' => (string) $term->status,
            'status_label' => $this->statusLabel((string) $term->status, $locale),
            'sort_order' => $term->sort_order,
            'members_count' => $membersCount === null
                ? ($term->relationLoaded('members') ? $term->members->count() : $term->members()->count())
                : (int) $membersCount,
            'translations' => $term->relationLoaded('translations')
                ? $term->translations->map(fn ($translation): array => [
                    'locale' => $translation->locale,
                    'title' => $translation->title,
                    'description' => $translation->description,
                ])->values()->all()
                : [],
        ];
    }

    private function localizedColumn(BoardTerm $term, string $field, string $locale): ?string
    {
        $value = $term->getAttribute("{$field}_{$locale}");

        return is_string($value) ? $value : null;
    }

    private function statusLabel(string $status, string $locale): string
    {
        return BoardStatus::tryFrom($status)?->label($locale) ?? $status;
    }
}
