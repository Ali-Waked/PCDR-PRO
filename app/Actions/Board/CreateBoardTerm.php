<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use App\Services\TranslationSaver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateBoardTerm
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
        private readonly SetCurrentBoardTerm $setCurrent,
        private readonly TranslationSaver $translations,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data): BoardTerm
    {
        return DB::transaction(function () use ($data): BoardTerm {
            /** @var array<string, array<string, mixed>> $translations */
            $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];

            $term = BoardTerm::create([
                'start_year' => (int) ($data['start_year'] ?? 0),
                'end_year' => (int) ($data['end_year'] ?? 0),
                'is_current' => false,
                'description_ar' => Arr::get($data, 'description_ar', Arr::get($translations, 'ar.description')),
                'description_en' => Arr::get($data, 'description_en', Arr::get($translations, 'en.description')),
                'status' => (string) ($data['status'] ?? 'draft'),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->translations->sync($term, $translations, ['title', 'description'], 'board_term_id', ['description']);

            if ((bool) ($data['is_current'] ?? false)) {
                $term = $this->setCurrent->handle($term);
            }

            $this->audit->record('board_term.created', 'board_terms', (string) $term->getKey(), null, $this->snapshot($term));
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
