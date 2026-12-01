<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AchievementMetric;
use App\Models\AchievementYear;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AchievementService
{
    private const CACHE_TTL = 300;

    /** @return Collection<int, AchievementYear> */
    public function adminYears(): Collection
    {
        return AchievementYear::query()
            ->withCount('metrics')
            ->orderByDesc('year')
            ->get();
    }

    public function findYearOrFail(int $id): AchievementYear
    {
        return AchievementYear::query()->with(['metrics' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])->findOrFail($id);
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $years = AchievementYear::query()->withCount('metrics')->get();

        return [
            'total' => $years->count(),
            'published' => $years->where('status', 'published')->count(),
            'draft' => $years->where('status', 'draft')->count(),
            'default_year' => optional($years->firstWhere('is_default', true))->year,
        ];
    }

    /** @param array<string, mixed> $data */
    public function saveYear(array $data, ?AchievementYear $year = null): AchievementYear
    {
        return DB::transaction(function () use ($data, $year): AchievementYear {
            $payload = [
                'year' => (int) $data['year'],
                'title_ar' => $data['title_ar'] ?? null,
                'title_en' => $data['title_en'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'report_type' => (string) ($data['report_type'] ?? 'achieved'),
                'status' => (string) ($data['status'] ?? 'draft'),
                'is_default' => array_key_exists('is_default', $data)
                    ? (bool) $data['is_default']
                    : (bool) ($year?->is_default ?? false),
                'published_at' => ($data['status'] ?? 'draft') === 'published' ? ($year?->published_at ?? now()) : null,
            ];

            $record = $year ?? new AchievementYear;
            $record->fill($payload);
            $record->save();

            if ($record->is_default) {
                $this->setDefault($record, (bool) ($data['is_default'] ?? false));
            }

            $this->flush();

            return $record->fresh(['metrics']);
        });
    }

    public function setDefault(AchievementYear $year, bool $isDefault = true): void
    {
        DB::transaction(function () use ($year, $isDefault): void {
            if ($isDefault) {
                if ($year->status !== 'published') {
                    throw ValidationException::withMessages(['is_default' => 'Default year must be published.']);
                }
                AchievementYear::query()->whereKeyNot($year->getKey())->update(['is_default' => false]);
                $year->forceFill(['is_default' => true])->save();
            } else {
                $year->forceFill(['is_default' => false])->save();
            }
            $this->flush();
        });
    }

    public function publishYear(AchievementYear $year): AchievementYear
    {
        $year->forceFill(['status' => 'published', 'published_at' => $year->published_at ?? now()])->save();
        $this->flush();

        return $year->fresh();
    }

    public function unpublishYear(AchievementYear $year): AchievementYear
    {
        $year->forceFill(['status' => 'draft', 'is_default' => false])->save();
        $this->flush();

        return $year->fresh();
    }

    public function archiveYear(AchievementYear $year): AchievementYear
    {
        $year->forceFill(['status' => 'archived', 'is_default' => false])->save();
        $this->flush();

        return $year->fresh();
    }

    public function deleteYear(AchievementYear $year): void
    {
        $year->delete();
        $this->flush();
    }

    /** @param array<string, mixed> $data */
    public function saveMetric(AchievementYear $year, array $data, ?AchievementMetric $metric = null): AchievementMetric
    {
        if ($metric !== null && $metric->achievement_year_id !== $year->getKey()) {
            throw ValidationException::withMessages(['metric' => 'Metric does not belong to year.']);
        }

        $payload = [
            'achievement_year_id' => $year->getKey(),
            'key' => (string) $data['key'],
            'label_ar' => (string) $data['label_ar'],
            'label_en' => (string) $data['label_en'],
            'value' => $data['value'] ?? 0,
            'unit_ar' => $data['unit_ar'] ?? null,
            'unit_en' => $data['unit_en'] ?? null,
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_visible' => (bool) ($data['is_visible'] ?? true),
        ];

        $record = $metric ?? new AchievementMetric;
        $record->fill($payload);
        $record->save();
        $this->flush();

        return $record->fresh();
    }

    public function deleteMetric(AchievementYear $year, AchievementMetric $metric): void
    {
        if ($metric->achievement_year_id !== $year->getKey()) {
            throw ValidationException::withMessages(['metric' => 'Metric does not belong to year.']);
        }
        $metric->delete();
        $this->flush();
    }

    /** @param array<int, int> $ids */
    public function reorderMetrics(AchievementYear $year, array $ids): void
    {
        DB::transaction(function () use ($year, $ids): void {
            foreach (array_values($ids) as $index => $id) {
                AchievementMetric::query()
                    ->where('achievement_year_id', $year->getKey())
                    ->whereKey($id)
                    ->update(['sort_order' => $index]);
            }
            $this->flush();
        });
    }

    /** @return Collection<int, AchievementYear> */
    public function publishedYears(): Collection
    {
        $key = $this->cacheKey('published-years');
        $cached = Cache::get($key);

        if ($this->isCachedYearList($cached)) {
            /** @var list<array<string, mixed>> $cached */
            return AchievementYear::query()->hydrate($cached);
        }

        Cache::forget($key);

        $years = AchievementYear::query()
            ->published()
            ->orderByDesc('year')
            ->get();

        Cache::put($key, $years->toArray(), self::CACHE_TTL);

        return $years;
    }

    public function resolvePublicYear(?int $requestedYear = null): ?AchievementYear
    {
        $years = $this->publishedYears();
        if ($years->isEmpty()) {
            return null;
        }

        if ($requestedYear !== null) {
            $match = $years->firstWhere('year', $requestedYear);
            if ($match) {
                return $this->loadPublicYear($match->getKey());
            }
        }

        $selected = $years->firstWhere('year', (int) now()->year)
            ?? $years->firstWhere('is_default', true)
            ?? $years->first();

        return $selected ? $this->loadPublicYear($selected->getKey()) : null;
    }

    public function loadPublicYear(int $id): ?AchievementYear
    {
        $key = $this->cacheKey('year-'.$id);
        $cached = Cache::get($key);

        if ($this->isCachedYearDetail($cached)) {
            /** @var array<string, mixed> $cached */
            $attributes = $cached;
            /** @var list<array<string, mixed>> $metricAttributes */
            $metricAttributes = $attributes['metrics'];
            unset($attributes['metrics']);

            $year = AchievementYear::query()->hydrate([$attributes])->first();

            if ($year !== null) {
                $year->setRelation('metrics', AchievementMetric::query()->hydrate($metricAttributes));

                return $year;
            }
        }

        Cache::forget($key);

        $year = AchievementYear::query()
            ->published()
            ->with(['metrics' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order')->orderBy('id')])
            ->find($id);

        if ($year !== null) {
            Cache::put($key, [
                ...$year->toArray(),
                'metrics' => $year->metrics->toArray(),
            ], self::CACHE_TTL);
        }

        return $year;
    }

    /** @return array<string, mixed>|null */
    public function homepagePayload(?string $locale = null): ?array
    {
        $year = $this->resolvePublicYear();
        if (! $year) {
            return null;
        }

        $locale = $locale ?: app()->getLocale();
        $isAr = str_starts_with($locale, 'ar');

        return [
            'year' => $year->year,
            'report_type' => $year->report_type,
            'title' => $isAr ? ($year->title_ar ?: (string) $year->year) : ($year->title_en ?: (string) $year->year),
            'description' => $isAr ? $year->description_ar : $year->description_en,
            'metrics' => $year->metrics->map(fn (AchievementMetric $m) => [
                'id' => $m->getKey(),
                'key' => $m->key,
                'label' => $isAr ? $m->label_ar : $m->label_en,
                'value' => $m->value,
                'unit' => $isAr ? $m->unit_ar : $m->unit_en,
                'description' => $isAr ? $m->description_ar : $m->description_en,
                'icon' => $m->icon,
            ])->values()->all(),
        ];
    }

    public function flush(): void
    {
        Cache::forget($this->cacheKey('published-years'));
        // Year-specific caches: cheap to clear by trying known published years.
        foreach (AchievementYear::query()->pluck('id') as $id) {
            Cache::forget($this->cacheKey('year-'.$id));
        }
    }

    private function isCachedYearList(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (! $this->isCachedYearAttributes($item)) {
                return false;
            }
        }

        return true;
    }

    private function isCachedYearDetail(mixed $value): bool
    {
        if (! $this->isCachedYearAttributes($value) || ! array_key_exists('metrics', $value)) {
            return false;
        }

        $metrics = $value['metrics'];

        if (! is_array($metrics) || ! array_is_list($metrics)) {
            return false;
        }

        foreach ($metrics as $metric) {
            if (! $this->isCachedMetricAttributes($metric)) {
                return false;
            }
        }

        return true;
    }

    private function isCachedYearAttributes(mixed $value): bool
    {
        return is_array($value)
            && array_key_exists('id', $value)
            && array_key_exists('year', $value)
            && array_key_exists('report_type', $value)
            && array_key_exists('is_default', $value);
    }

    private function isCachedMetricAttributes(mixed $value): bool
    {
        return is_array($value)
            && array_key_exists('id', $value)
            && array_key_exists('key', $value)
            && array_key_exists('value', $value);
    }

    private function cacheKey(string $suffix): string
    {
        return 'achievements.'.$suffix;
    }
}
