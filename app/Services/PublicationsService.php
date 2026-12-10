<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FundingOpportunity;
use App\Models\HumanitarianIndicator;
use App\Models\MapLayer;
use App\Models\Publication;
use App\Support\RichText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class PublicationsService
{
    /**
     * @return array{items: list<array<string,mixed>>, meta: array<string,mixed>}
     */
    public function list(string $locale, ?string $type = null, int $perPage = 12, ?string $search = null): array
    {
        $query = Publication::query()
            ->with(['translations', 'cover.translations', 'file.translations'])
            ->publiclyVisible()
            ->when($type, fn (Builder $q) => $q->where('type', $type))
            ->when($search !== null && trim($search) !== '', function (Builder $q) use ($search, $locale): void {
                $term = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->whereHas('translations', function (Builder $t) use ($term, $locale): void {
                    $t->where('locale', $locale)
                        ->where(function (Builder $w) use ($term): void {
                            $w->where('title', 'like', $term)
                                ->orWhere('summary', 'like', $term);
                        });
                });
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('publication_date')
            ->orderByDesc('published_at')
            ->orderBy('display_order');

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        return [
            'items' => collect($paginator->items())
                ->map(fn (Publication $p) => $this->serialize($p, $locale))
                ->filter(fn (array $item): bool => filled($item['title']) && ! $this->isPlaceholderTitle((string) ($item['title'] ?? '')))
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function detail(string $locale, string $slug): ?array
    {
        $publication = Publication::query()
            ->with(['translations', 'cover.translations', 'file.translations'])
            ->publiclyVisible()
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('slug', $slug))
            ->first();

        if (! $publication) {
            return null;
        }

        $record = $this->serialize($publication, $locale, true);

        if ($this->isPlaceholderTitle((string) ($record['title'] ?? ''))) {
            return null;
        }

        return $record;
    }

    /**
     * @param  list<string>  $types
     * @return array<string,int>
     */
    public function typeCounts(string $locale, array $types, ?string $search = null): array
    {
        $base = Publication::query()
            ->publiclyVisible()
            ->whereIn('type', $types)
            ->when($search !== null && trim($search) !== '', function (Builder $q) use ($search, $locale): void {
                $term = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->whereHas('translations', function (Builder $t) use ($term, $locale): void {
                    $t->where('locale', $locale)
                        ->where(function (Builder $w) use ($term): void {
                            $w->where('title', 'like', $term)
                                ->orWhere('summary', 'like', $term);
                        });
                });
            });

        $counts = (clone $base)
            ->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type')
            ->map(fn ($v) => (int) $v)
            ->all();

        $result = [];
        foreach ($types as $type) {
            $result[$type] = $counts[$type] ?? 0;
        }

        return $result;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function related(string $locale, Publication $publication, int $limit = 3): array
    {
        return Publication::query()
            ->with(['translations', 'cover.translations', 'file.translations'])
            ->publiclyVisible()
            ->whereKeyNot($publication->getKey())
            ->when($publication->type, fn (Builder $q) => $q->where('type', $publication->type))
            ->orderByDesc('publication_date')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (Publication $p) => $this->serialize($p, $locale))
            ->filter(fn (array $item): bool => filled($item['title']) && ! $this->isPlaceholderTitle((string) ($item['title'] ?? '')))
            ->values()
            ->all();
    }

    public function findPublicBySlug(string $locale, string $slug): ?Publication
    {
        return Publication::query()
            ->with(['translations', 'cover.translations', 'file.translations'])
            ->publiclyVisible()
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('slug', $slug))
            ->first();
    }

    private function isPlaceholderTitle(string $title): bool
    {
        $t = mb_strtolower(trim($title));

        return str_contains($t, 'مسودة داخلية')
            || str_contains($t, '(نموذج)')
            || str_contains($t, 'internal draft');
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function indicators(string $locale, ?string $category = null, int $limit = 12): array
    {
        return HumanitarianIndicator::query()
            ->with('translations')
            ->publiclyVisible()
            ->when($category, fn (Builder $q) => $q->where('category', $category))
            ->orderBy('display_order')
            ->orderByDesc('as_of_date')
            ->limit($limit)
            ->get()
            ->map(fn (HumanitarianIndicator $i) => $this->serializeIndicator($i, $locale))
            ->values()
            ->all();
    }

    /**
     * @return array<string,mixed>
     */
    public function serialize(Publication $publication, string $locale, bool $full = false): array
    {
        $t = $publication->translate($locale);
        $cover = $publication->cover;
        $file = $publication->file;

        $fileUrl = null;

        if ($file !== null) {
            // Public report files must be non-restricted to be downloadable by visitors.
            // Restricted files remain accessible only through signed+authorized download.
            $fileUrl = $file->is_restricted
                ? null
                : MediaUrl::for($file, $locale);
        }

        $fileSize = is_numeric($file?->size_bytes ?? null) ? (int) $file->size_bytes : null;

        return [
            'id' => $publication->id,
            'type' => $publication->type,
            'title' => $t?->title,
            'slug' => $t?->slug,
            'summary' => $t?->summary,
            'body' => $full ? RichText::render($t?->body, $locale) : null,
            'externalUrl' => $t?->external_url,
            'fileLabel' => $t?->file_label,
            'sourceName' => $publication->source_name,
            'authorName' => $publication->author_name,
            'geographicScope' => $publication->geographic_scope,
            'publicationDate' => $publication->publication_date?->toDateString(),
            'publishedAt' => $publication->published_at?->toIso8601String(),
            'coverUrl' => $cover ? MediaUrl::for($cover, $locale) : null,
            'coverAlt' => $cover?->translate($locale)?->alt_text ?: $t?->title,
            'fileUrl' => $fileUrl,
            'fileName' => $file?->original_name,
            'fileMime' => $file?->mime_type,
            'fileSize' => $fileSize,
            'fileIsRestricted' => (bool) $file?->is_restricted,
        ];
    }

    /**
     * Approved public map layers. Layers are only returned when published,
     * marked public, and carrying decodable GeoJSON. Raw or unapproved
     * geographic data is never exposed.
     *
     * @return list<array<string,mixed>>
     */
    public function mapLayers(string $locale, int $limit = 6): array
    {
        return MapLayer::query()
            ->with('translations')
            ->publiclyVisible()
            ->orderBy('display_order')
            ->orderByDesc('as_of_date')
            ->limit($limit)
            ->get()
            ->map(function (MapLayer $layer) use ($locale): array {
                $translation = $layer->translate($locale);
                $geojson = is_string($layer->geojson) ? json_decode($layer->geojson, true) : null;

                return [
                    'id' => $layer->id,
                    'title' => $translation?->title,
                    'slug' => $translation?->slug,
                    'description' => $translation?->description,
                    'layerType' => $layer->layer_type,
                    'geojson' => is_array($geojson) ? $geojson : null,
                    'sourceName' => $layer->source_name,
                    'sourceUrl' => $layer->source_url,
                    'asOfDate' => $layer->as_of_date?->toDateString(),
                ];
            })
            ->filter(fn (array $item): bool => filled($item['title']) && $item['geojson'] !== null)
            ->values()
            ->all();
    }

    /**
     * Published funding and partnership opportunities approved for the public.
     *
     * @return list<array<string,mixed>>
     */
    public function fundingOpportunities(string $locale, int $limit = 8): array
    {
        return FundingOpportunity::query()
            ->with('translations')
            ->publiclyVisible()
            ->orderBy('display_order')
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->limit($limit)
            ->get()
            ->map(fn (FundingOpportunity $opportunity): array => $this->serializeFunding($opportunity, $locale))
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function fundingDetail(string $locale, string $slug): ?array
    {
        $opportunity = FundingOpportunity::query()
            ->with('translations')
            ->publiclyVisible()
            ->whereHas('translations', fn (Builder $query) => $query
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->first();

        return $opportunity === null ? null : $this->serializeFunding($opportunity, $locale, true);
    }

    /**
     * @return array<string,mixed>
     */
    private function serializeFunding(FundingOpportunity $opportunity, string $locale, bool $full = false): array
    {
        $translation = $opportunity->translate($locale);

        return [
            'id' => $opportunity->id,
            'category' => $opportunity->category,
            'title' => $translation?->title,
            'slug' => $translation?->slug,
            'summary' => $translation?->summary,
            'description' => $full ? $translation?->description : null,
            'eligibility' => $full ? $translation?->eligibility : null,
            'howToApply' => $full ? $translation?->how_to_apply : null,
            'deadline' => $opportunity->deadline?->toDateString(),
            'geographicScope' => $opportunity->geographic_scope,
            'donorName' => $opportunity->donor_name,
            'amountLabel' => $opportunity->amount_label,
            'currency' => $opportunity->currency,
            'referenceCode' => $opportunity->reference_code,
            'isOpen' => $opportunity->isOpen(),
            'url' => filled($translation?->slug)
                ? route('public.funding.show', ['locale' => $locale, 'slug' => $translation->slug])
                : null,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function serializeIndicator(HumanitarianIndicator $indicator, string $locale): array
    {
        $t = $indicator->translate($locale);

        return [
            'id' => $indicator->id,
            'category' => $indicator->category,
            'title' => $t?->title,
            'summary' => $t?->summary,
            'methodologyNote' => $t?->methodology_note,
            'value' => $indicator->value,
            'unit' => $indicator->unit,
            'period' => $indicator->period,
            'geographicScope' => $indicator->geographic_scope,
            'sourceName' => $indicator->source_name,
            'sourceUrl' => $indicator->source_url,
            'asOfDate' => $indicator->as_of_date?->toDateString(),
        ];
    }
}
