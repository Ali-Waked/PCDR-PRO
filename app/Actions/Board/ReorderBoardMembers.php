<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Services\AuditService;
use App\Services\BoardCache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ReorderBoardMembers
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly BoardCache $cache,
    ) {}

    /**
     * Normalize either a list of `{id, sort_order}` entries or an id-keyed map.
     *
     * @param  array<int|string, mixed>  $orders
     * @return list<BoardMember>
     */
    public function handle(BoardTerm $term, array $orders): array
    {
        $normalized = [];

        foreach ($orders as $key => $value) {
            if (is_array($value)) {
                $id = (int) ($value['id'] ?? 0);
                $order = (int) ($value['sort_order'] ?? $value['order'] ?? 0);
            } else {
                $id = (int) $key;
                $order = (int) $value;
            }

            if ($id <= 0) {
                continue;
            }

            $normalized[$id] = $order;
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('لم يتم إرسال ترتيب صالح لأعضاء المجلس.');
        }

        $members = BoardMember::query()
            ->forTerm($term->getKey())
            ->whereIn('id', array_keys($normalized))
            ->ordered()
            ->get();

        if ($members->count() !== count($normalized)) {
            throw new InvalidArgumentException('أحد الأعضاء المحددين لا ينتمي إلى هذه الفترة.');
        }

        $before = $members->mapWithKeys(fn (BoardMember $member): array => [
            (string) $member->getKey() => $member->sort_order,
        ])->all();

        DB::transaction(function () use ($members, $normalized): void {
            foreach ($members as $member) {
                $member->forceFill(['sort_order' => $normalized[(int) $member->getKey()]])->save();
            }
        });

        $this->audit->record('board_member.reordered', 'board_members', (string) $term->getKey(), $before, $normalized, [
            'board_term_id' => $term->getKey(),
        ]);
        $this->cache->flush();

        return $members->sortBy(fn (BoardMember $member): int => $normalized[(int) $member->getKey()])
            ->values()
            ->all();
    }
}
