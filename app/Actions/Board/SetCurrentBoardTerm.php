<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class SetCurrentBoardTerm
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardTerm $term): BoardTerm
    {
        return DB::transaction(function () use ($term): BoardTerm {
            /** @var list<int> $previous */
            $previous = BoardTerm::query()
                ->where('is_current', true)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            BoardTerm::query()
                ->where('is_current', true)
                ->whereKeyNot($term->getKey())
                ->update(['is_current' => false]);

            $term->forceFill(['is_current' => true])->save();

            $this->audit->record('board_term.current_changed', 'board_terms', (string) $term->getKey(), [
                'current_term_ids' => $previous,
            ], [
                'current_term_id' => $term->getKey(),
            ]);
            $this->cache->flush();

            return $term->refresh();
        });
    }
}
