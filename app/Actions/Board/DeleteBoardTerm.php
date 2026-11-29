<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class DeleteBoardTerm
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardTerm $term): BoardTerm
    {
        $before = [
            'is_current' => $term->is_current,
            'status' => (string) $term->status,
        ];

        DB::transaction(function () use ($term): void {
            if ($term->is_current) {
                $term->forceFill(['is_current' => false])->save();
            }

            $term->delete();
        });

        $this->audit->record('board_term.deleted', 'board_terms', (string) $term->getKey(), $before, null);
        $this->cache->flush();

        return $term;
    }
}
