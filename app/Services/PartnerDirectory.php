<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DirectoryPartner;
use App\Models\DirectoryPartnerCategory;
use App\Models\Media;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the only public representation of the partner directory.
 *
 * The payload is derived from the CMS tables on every request: there is no
 * second data store and no cache that could keep an unpublished partner live.
 * Every visible partner is represented only by a public Media Library image.
 */
final class PartnerDirectory
{
    /**
     * @return array{
     *     categories: list<array<string, mixed>>,
     *     groups: list<array<string, mixed>>,
     *     activeCategory: string,
     *     total: int,
     *     hasPartners: bool
     * }
     */
    public function overview(string $locale, ?string $categorySlug = null): array
    {
        $partners = DirectoryPartner::query()
            ->visibleToPublic()
            ->where(static function (Builder $query): void {
                $query->whereNull('directory_partner_category_id')
                    ->orWhereHas('category', static fn (Builder $categoryQuery): Builder => $categoryQuery->active());
            })
            ->whereHas('logo', static fn (Builder $logoQuery): Builder => $logoQuery
                ->where('type', 'image')
                ->where('is_restricted', false))
            ->with(['category.translations', 'logo'])
            ->ordered()
            ->get();

        $activeCategories = DirectoryPartnerCategory::query()
            ->active()
            ->with('translations')
            ->ordered()
            ->get();

        $categories = $activeCategories->map(fn (DirectoryPartnerCategory $category): array => [
            'slug' => $category->slug,
            'name' => $category->t('name', $locale) ?: $category->slug,
            'count' => $partners->where('directory_partner_category_id', $category->id)->count(),
        ])->values()->all();

        $uncategorized = $partners->whereNull('directory_partner_category_id')->values();
        if ($uncategorized->isNotEmpty()) {
            $categories[] = [
                'slug' => 'other',
                'name' => (string) __('website.ui.partner_directory.other_partners', [], $locale),
                'count' => $uncategorized->count(),
            ];
        }

        $validSlugs = array_column($categories, 'slug');
        $active = is_string($categorySlug) && in_array($categorySlug, $validSlugs, true)
            ? $categorySlug
            : 'all';

        $groups = [];
        foreach ($activeCategories as $category) {
            if ($active !== 'all' && $active !== $category->slug) {
                continue;
            }

            $categoryPartners = $partners->where('directory_partner_category_id', $category->id)->values();
            if ($categoryPartners->isEmpty()) {
                continue;
            }

            $groups[] = [
                'slug' => $category->slug,
                'name' => $category->t('name', $locale) ?: $category->slug,
                'partners' => $categoryPartners
                    ->map(fn (DirectoryPartner $partner): array => $this->partner($partner, $locale))
                    ->all(),
            ];
        }

        if ($uncategorized->isNotEmpty() && ($active === 'all' || $active === 'other')) {
            $groups[] = [
                'slug' => 'other',
                'name' => (string) __('website.ui.partner_directory.other_partners', [], $locale),
                'partners' => $uncategorized
                    ->map(fn (DirectoryPartner $partner): array => $this->partner($partner, $locale))
                    ->all(),
            ];
        }

        return [
            'categories' => $categories,
            'groups' => $groups,
            'activeCategory' => $active,
            'total' => $partners->count(),
            'hasPartners' => $partners->isNotEmpty(),
        ];
    }

    /**
     * Only the logo leaves this method: no partner name, description, year,
     * website, status or internal identifier is safe or meaningful to visitors.
     *
     * @return array{logo: array{url: string, alt: string, width: ?int, height: ?int}}
     */
    private function partner(DirectoryPartner $partner, string $locale): array
    {
        /** @var Media $logo */
        $logo = $partner->logo;

        return [
            'logo' => [
                'url' => MediaUrl::for($logo, $locale),
                'alt' => (string) __('website.ui.partner_directory.partner_logo', [], $locale),
                'width' => $logo->width,
                'height' => $logo->height,
            ],
        ];
    }
}
