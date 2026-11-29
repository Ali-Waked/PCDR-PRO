<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Enums\BoardStatus;
use App\Models\BoardMember;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;

final class ArchiveBoardMember
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    public function handle(BoardMember $member): BoardMember
    {
        $before = ['status' => (string) $member->status];

        DB::transaction(function () use ($member): void {
            $member->forceFill(['status' => BoardStatus::archived->value])->save();
        });

        $archived = $member->refresh()->load(['translations', 'photo']);

        $this->audit->record('board_member.archived', 'board_members', (string) $archived->getKey(), $before, [
            'status' => BoardStatus::archived->value,
        ]);
        $this->cache->flush();

        return $archived;
    }
}
