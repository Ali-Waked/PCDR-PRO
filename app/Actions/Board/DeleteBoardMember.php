<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardMember;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class DeleteBoardMember
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardMember $member): BoardMember
    {
        $before = [
            'slug' => $member->slug,
            'position' => $member->position?->value,
            'status' => (string) $member->status,
        ];

        DB::transaction(function () use ($member): void {
            $member->delete();
        });

        $this->audit->record('board_member.deleted', 'board_members', (string) $member->getKey(), $before, null);
        $this->cache->flush();

        return $member;
    }
}
