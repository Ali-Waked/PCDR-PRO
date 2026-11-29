<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class UpdateBoardTerm
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
        private readonly SetCurrentBoardTerm $setCurrent,
        private readonly TranslationSaver $translations,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(BoardTerm $term, array $data): BoardTerm
    {
        return DB::transaction(function () use ($term, $data): BoardTerm {
            $before = $this->snapshot($term);

            /** @var array<string, array<string, mixed>> $translations */
            $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];

            $attributes = [];
            foreach (['start_year', 'end_year', 'description_ar', 'description_en', 'status', 'sort_order'] as $field) {
                if (array_key_exists($field, $data)) {
                    $attributes[$field] = $data[$field];
                }
            }

            $attributes['description_ar'] ??= Arr::get($translations, 'ar.description');
            $attributes['description_en'] ??= Arr::get($translations, 'en.description');

            $term->fill($attributes);
            $term->save();

            $this->translations->sync($term, $translations, ['title', 'description'], 'board_term_id', ['description']);

            if (array_key_exists('is_current', $data) && (bool) $data['is_current']) {
                $term = $this->setCurrent->handle($term);
            } elseif (array_key_exists('is_current', $data) && $term->is_current) {
                $term->forceFill(['is_current' => false])->save();
            }

            $this->audit->record('board_term.updated', 'board_terms', (string) $term->getKey(), $before, $this->snapshot($term));
            $this->cache->flush();

            return $term->refresh()->load('translations');
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(BoardTerm $term): array
    {
        return [
            'start_year' => $term->start_year,
            'end_year' => $term->end_year,
            'is_current' => $term->is_current,
            'status' => $term->status,
            'sort_order' => $term->sort_order,
        ];
    }
}
