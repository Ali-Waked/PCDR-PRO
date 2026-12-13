<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Map;
use App\Models\MapAttachment;
use App\Models\MapLayer;
use App\Models\Media;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Public serialization for institutional maps.
 *
 * Only published, public and safety-reviewed maps are exposed. Individual
 * layers are filtered with the same rules. Feature properties are reduced to a
 * small presentation whitelist so demo/operational metadata cannot leak
 * sensitive fields into the public payload.
 */
final class MapsService
{
    private const PUBLIC_PROPERTIES = [
        'name', 'label', 'title', 'description', 'category', 'value',
        'unit', 'status', 'color', 'icon', 'code',
    ];

    /**
     * @return array{
     *     maps: list<array<string, mixed>>,
     *     types: list<array<string, mixed>>,
     *     totals: array{all: int, interactive: int, static: int},
     *     demo: bool
     * }
     */
    public function index(string $locale): array
    {
        $maps = $this->publicQuery()
            ->with(['translations', 'staticMedia.translations'])
            ->withCount('layers')
            ->orderBy('display_order')
            ->orderByDesc('last_updated_date')
            ->orderBy('id')
            ->get();

        $items = $maps
            ->map(fn (Map $map): array => $this->serializeCard($map, $locale))
            ->values()
            ->all();

        $types = [];
        foreach (Map::types() as $key => $labels) {
            $count = $maps->where('map_type', $key)->count();

            if ($count > 0) {
                $types[] = [
                    'key' => $key,
                    'label' => $labels[$locale] ?? $labels['en'],
                    'count' => $count,
                ];
            }
        }

        return [
            'maps' => $items,
            'types' => $types,
            'totals' => [
                'all' => count($items),
                'interactive' => $maps->whereIn('publication_mode', [Map::MODE_INTERACTIVE, Map::MODE_ATTACHMENTS])->count(),
                'static' => $maps->where('publication_mode', Map::MODE_STATIC)->count(),
            ],
            'demo' => $maps->contains(fn (Map $map): bool => $map->is_demo || $map->verification_status === Map::VERIFICATION_DEMO),
        ];
    }

    /** @return array<string, mixed>|null */
    public function findPublic(string $locale, string $slug): ?array
    {
        $map = $this->publicQuery()
            ->whereHas('translations', fn (Builder $translations): Builder => $translations
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->with([
                'translations',
                'staticMedia.translations',
                'layers.translations',
                'layers' => fn ($query) => $query
                    ->where('status', 'published')
                    ->where('is_public', true)
                    ->where('safety_reviewed', true)
                    ->whereNotNull('geojson'),
                'attachments.media.translations',
            ])
            ->first();

        return $map instanceof Map ? $this->serializeDetail($map, $locale, true) : null;
    }

    /** @return array<string, mixed> */
    public function preview(Map $map, string $locale): array
    {
        $map->loadMissing([
            'translations',
            'staticMedia.translations',
            'layers.translations',
            'attachments.media.translations',
        ]);

        return $this->serializeDetail($map, $locale, false);
    }

    /** @return Builder<Map> */
    private function publicQuery(): Builder
    {
        return Map::query()
            ->publiclyVisible()
            ->whereHas('translations', fn (Builder $translations): Builder => $translations
                ->whereIn('locale', array_values((array) config('website.locales', ['ar', 'en'])))
                ->whereNotNull('title'));
    }

    /** @return array<string, mixed> */
    private function serializeCard(Map $map, string $locale): array
    {
        $translation = $map->translate($locale) ?? $map->translate('en');
        $isDemo = $map->is_demo || $map->verification_status === Map::VERIFICATION_DEMO;

        return [
            'id' => (int) $map->id,
            'slug' => (string) ($translation?->slug ?? ''),
            'title' => (string) ($translation?->title ?? ''),
            'description' => (string) ($translation?->description ?? ''),
            'type' => (string) $map->map_type,
            'typeLabel' => $map->typeLabel($locale),
            'mode' => (string) $map->publication_mode,
            'modeLabel' => $map->modeLabel($locale),
            'sourceName' => $map->source_name,
            'sourceUrl' => $map->source_url,
            'collectionDate' => $map->collection_date?->toDateString(),
            'lastUpdatedDate' => $map->last_updated_date?->toDateString(),
            'verificationStatus' => (string) $map->verification_status,
            'verificationLabel' => $map->verificationLabel($locale),
            'isDemo' => $isDemo,
            'demoWarning' => $this->demoWarning($isDemo, $locale),
            'layerCount' => (int) ($map->layers_count ?? $map->layers()->count()),
            'url' => route('public.maps.show', ['locale' => $locale, 'slug' => $translation?->slug ?? ''], false),
            'static' => $this->staticPayload($map, $locale),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDetail(Map $map, string $locale, bool $publicOnly): array
    {
        $translation = $map->translate($locale) ?? $map->translate('en');
        $layers = $map->layers
            ->when($publicOnly, fn (Collection $layers): Collection => $layers->filter(
                fn (MapLayer $layer): bool => $this->layerIsPublic($layer),
            ))
            ->values();

        $attachments = $map->attachments
            ->filter(fn (MapAttachment $attachment): bool => $this->attachmentIsPublic($attachment))
            ->values();

        $isDemo = $map->is_demo
            || $map->verification_status === Map::VERIFICATION_DEMO
            || $layers->contains(fn (MapLayer $layer): bool => (bool) $layer->is_demo);

        return [
            ...$this->serializeCard($map, $locale),
            'caption' => $translation?->caption,
            'layers' => $layers->map(fn (MapLayer $layer): array => $this->serializeLayer($layer, $locale))->all(),
            'attachments' => $attachments
                ->map(fn (MapAttachment $attachment): array => [
                    'id' => (int) $attachment->id,
                    'kind' => (string) $attachment->kind,
                    'media' => $this->mediaPayload($attachment->media, $locale),
                ])
                ->filter(fn (array $item): bool => $item['media'] !== null)
                ->values()
                ->all(),
            'isDemo' => $isDemo,
            'demoWarning' => $this->demoWarning($isDemo, $locale),
            'updatedAt' => $map->updated_at?->toIso8601String(),
        ];
    }

    private function layerIsPublic(MapLayer $layer): bool
    {
        return $layer->isPublished()
            && (bool) $layer->is_public
            && (bool) $layer->safety_reviewed
            && is_string($layer->geojson)
            && $layer->geojson !== '';
    }

    private function attachmentIsPublic(MapAttachment $attachment): bool
    {
        $media = $attachment->media;

        return $media instanceof Media && ! $media->is_restricted;
    }

    /** @return array<string, mixed> */
    private function serializeLayer(MapLayer $layer, string $locale): array
    {
        $translation = $layer->translate($locale) ?? $layer->translate('en');
        $geojson = null;

        if (is_string($layer->geojson) && $layer->geojson !== '') {
            $decoded = json_decode($layer->geojson, true);

            if (is_array($decoded)) {
                $geojson = $this->sanitizeGeoJson($decoded);
            }
        }

        return [
            'id' => (int) $layer->id,
            'title' => (string) ($translation?->title ?? ''),
            'description' => (string) ($translation?->description ?? ''),
            'layerType' => (string) $layer->layer_type,
            'sourceName' => $layer->source_name,
            'sourceUrl' => $layer->source_url,
            'asOfDate' => $layer->as_of_date?->toDateString(),
            'styleColor' => $layer->style_color,
            'styleOpacity' => $layer->style_opacity,
            'legend' => $this->legendPayload($layer->legend, $locale),
            'isDemo' => (bool) $layer->is_demo,
            'featureCount' => $this->featureCount($geojson),
            'geojson' => $geojson,
        ];
    }

    /**
     * @param  array<string, mixed>  $geojson
     * @return array<string, mixed>
     */
    private function sanitizeGeoJson(array $geojson): array
    {
        $type = $geojson['type'] ?? null;

        if ($type === 'FeatureCollection') {
            $geojson['features'] = array_map(
                fn (mixed $feature): mixed => $this->sanitizeFeature($feature),
                is_array($geojson['features'] ?? null) ? $geojson['features'] : [],
            );
        } elseif ($type === 'Feature') {
            $geojson = $this->sanitizeFeature($geojson);
        }

        return $geojson;
    }

    /** @return array<string, mixed> */
    private function sanitizeFeature(mixed $feature): array
    {
        if (! is_array($feature)) {
            return ['type' => 'Feature', 'geometry' => null, 'properties' => []];
        }

        $properties = $feature['properties'] ?? [];

        if (! is_array($properties)) {
            $properties = [];
        }

        $safe = [];
        foreach (self::PUBLIC_PROPERTIES as $key) {
            if (array_key_exists($key, $properties) && is_scalar($properties[$key])) {
                $safe[$key] = $properties[$key];
            }
        }

        $feature['properties'] = $safe;

        return $feature;
    }

    private function featureCount(?array $geojson): int
    {
        if ($geojson === null) {
            return 0;
        }

        if (($geojson['type'] ?? null) === 'FeatureCollection') {
            return count(is_array($geojson['features'] ?? null) ? $geojson['features'] : []);
        }

        return ($geojson['type'] ?? null) === 'Feature' ? 1 : 0;
    }

    /** @return list<array{label: string, color: string|null}> */
    private function legendPayload(?string $legend, string $locale): array
    {
        if (! is_string($legend) || trim($legend) === '') {
            return [];
        }

        $decoded = json_decode($legend, true);

        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(function (array $item) use ($locale): array {
                $label = $item['label'] ?? '';
                $text = is_array($label) ? ($label[$locale] ?? $label['en'] ?? $label['ar'] ?? '') : $label;

                return [
                    'label' => (string) $text,
                    'color' => isset($item['color']) && is_string($item['color']) ? $item['color'] : null,
                ];
            })
            ->filter(fn (array $item): bool => $item['label'] !== '')
            ->values()
            ->all();
    }

    /** @return array<string, mixed>|null */
    private function staticPayload(Map $map, string $locale): ?array
    {
        $media = $map->staticMedia;

        if (! $media instanceof Media || $media->is_restricted) {
            return null;
        }

        return [
            ...$this->mediaPayload($media, $locale),
            'isPdf' => str_contains(strtolower((string) $media->mime_type), 'pdf'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function mediaPayload(?Media $media, string $locale): ?array
    {
        if (! $media instanceof Media || $media->is_restricted) {
            return null;
        }

        $translation = $media->translate($locale) ?? $media->translate('en');

        return [
            'id' => (int) $media->id,
            'url' => MediaUrl::for($media, $locale),
            'mime' => $media->mime_type,
            'name' => $media->original_name,
            'alt' => (string) ($translation?->alt_text ?? ''),
            'caption' => $translation?->caption,
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    private function demoWarning(bool $isDemo, string $locale): ?string
    {
        if (! $isDemo) {
            return null;
        }

        return $locale === 'ar'
            ? 'بيانات تجريبية — ليست بيانات ميدانية فعلية'
            : 'Demo data — not verified field data';
    }
}
