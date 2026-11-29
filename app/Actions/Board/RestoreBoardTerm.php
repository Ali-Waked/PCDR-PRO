<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class RestoreBoardTerm
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardTerm $term): BoardTerm
    {
        DB::transaction(function () use ($term): void {
            $term->restore();
        });

        $restored = $term->refresh()->load('translations');

        $this->audit->record('board_term.restored', 'board_terms', (string) $restored->getKey(), null, [
            'status' => (string) $restored->status,
        ]);
        $this->cache->flush();

        return $restored;
    }
}
