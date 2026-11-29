<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardMember;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class RestoreBoardMember
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardMember $member): BoardMember
    {
        DB::transaction(function () use ($member): void {
            $member->restore();
        });

        $restored = $member->refresh()->load(['translations', 'photo']);

        $this->audit->record('board_member.restored', 'board_members', (string) $restored->getKey(), null, [
            'slug' => $restored->slug,
            'status' => (string) $restored->status,
        ]);
        $this->cache->flush();

        return $restored;
    }
}
