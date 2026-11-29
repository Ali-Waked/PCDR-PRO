<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Http\Resources\Board\BoardMemberAdminResource;
use App\Http\Resources\Board\BoardMemberPublicResource;
use App\Http\Resources\Board\BoardTermResource;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use Illuminate\Support\Facades\Cache;

final class BoardQueryService
{
    private const CACHE_SECONDS = 300;

    public function __construct(private readonly PublicContentService $content) {}

    /**
     * @return array{term: array<string, mixed>|null, terms: list<array<string, mixed>>, members: list<array<string, mixed>>, content: array<string, mixed>}
     */
    public function publicIndex(string $locale, ?int $termId): array
    {
        /** @var array<string, array{term: array<string, mixed>|null, terms: list<array<string, mixed>>, members: list<array<string, mixed>>, content: array<string, mixed>}> $cached */
        $cached = Cache::remember(BoardCache::PUBLIC_INDEX_KEY, self::CACHE_SECONDS, fn (): array => []);
        $variant = $locale.'|'.($termId === null ? 'current' : (string) $termId);

        if (isset($cached[$variant])) {
            return $cached[$variant];
        }

        $data = $this->buildPublicIndex($locale, $termId);
        $cached[$variant] = $data;

        Cache::put(BoardCache::PUBLIC_INDEX_KEY, $cached, self::CACHE_SECONDS);

        return $data;
    }

    /** @return list<array<string, mixed>> */
    public function adminTerms(): array
    {
        $terms = BoardTerm::query()
            ->with('translations')
            ->withCount('members')
            ->orderBy('is_current', 'desc')
            ->ordered()
            ->get();

        return BoardTermResource::collection($terms)->resolve();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function adminMembers(?int $termId, array $filters = []): array
    {
        $search = addcslashes(trim((string) ($filters['search'] ?? '')), '\\%_');
        $status = (string) ($filters['status'] ?? '');
        $position = (string) ($filters['position'] ?? '');

        $query = BoardMember::query()
            ->with(['translations', 'photo', 'term.translations', 'creator', 'updater']);

        if ($termId !== null && $termId > 0) {
            $query->forTerm($termId);
        }

        if (in_array($status, BoardStatus::values(), true)) {
            $query->where('status', $status);
        }

        if (in_array($position, BoardPosition::values(), true)) {
            $query->where('position', $position);
        }

        if ($search !== '') {
            $query->where(function ($inner) use ($search): void {
                $inner->where('slug', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        $members = $query->get()->sort(function (BoardMember $left, BoardMember $right): int {
            $comparison = $this->positionWeight($left) <=> $this->positionWeight($right);

            return $comparison !== 0
                ? $comparison
                : ($left->sort_order <=> $right->sort_order ?: $left->id <=> $right->id);
        })->values();

        return BoardMemberAdminResource::collection($members)->resolve();
    }

    /** @return array<string, mixed> */
    public function dashboardSummary(): array
    {
        $current = BoardTerm::query()
            ->with('translations')
            ->withCount('members')
            ->where('is_current', true)
            ->first();

        return [
            'current_term' => $current instanceof BoardTerm ? BoardTermResource::make($current)->resolve() : null,
            'published' => BoardMember::query()->published()->count(),
            'draft' => BoardMember::query()->where('status', BoardStatus::draft->value)->count(),
            'missing_consent' => BoardMember::query()
                ->where(function ($query): void {
                    $query->where('consent_obtained', false)->orWhereNull('consent_date');
                })
                ->count(),
        ];
    }

    /** @return list<array{loc: string, alternates: list<array{hreflang: string, href: string}>, priority: string}> */
    public function sitemapEntries(): array
    {
        $locales = array_values(array_filter(
            (array) config('website.locales', ['ar', 'en']),
            static fn (mixed $locale): bool => is_string($locale) && $locale !== '',
        ));

        $entries = [];

        foreach ($locales as $locale) {
            $alternates = [];

            foreach ($locales as $alternate) {
                $alternates[] = [
                    'hreflang' => $alternate,
                    'href' => url('/'.$alternate.'/about/board'),
                ];
            }

            $entries[] = [
                'loc' => url('/'.$locale.'/about/board'),
                'alternates' => $alternates,
                'priority' => '0.7',
            ];
        }

        return $entries;
    }

    /**
     * @return array{term: array<string, mixed>|null, terms: list<array<string, mixed>>, members: list<array<string, mixed>>, content: array<string, mixed>}
     */
    private function buildPublicIndex(string $locale, ?int $termId): array
    {
        $terms = BoardTerm::query()
            ->whereIn('status', [BoardStatus::published->value, BoardStatus::archived->value])
            ->with('translations')
            ->withCount('members')
            ->orderBy('is_current', 'desc')
            ->ordered()
            ->get();

        $selected = $termId !== null
            ? $terms->firstWhere('id', $termId)
            : $terms->firstWhere('is_current', true) ?? $terms->first();

        $members = [];

        if ($selected instanceof BoardTerm) {
            $published = BoardMember::query()
                ->forTerm($selected->getKey())
                ->published()
                ->where('consent_obtained', true)
                ->whereNotNull('consent_date')
                ->where('published_at', '<=', now())
                ->with(['translations', 'photo'])
                ->get()
                ->sort(function (BoardMember $left, BoardMember $right): int {
                    $comparison = $this->positionWeight($left) <=> $this->positionWeight($right);

                    return $comparison !== 0
                        ? $comparison
                        : ($left->sort_order <=> $right->sort_order ?: $left->id <=> $right->id);
                })->values();

            $members = BoardMemberPublicResource::collection($published)->resolve();
        }

        return [
            'term' => $selected instanceof BoardTerm ? BoardTermResource::make($selected)->resolve() : null,
            'terms' => BoardTermResource::collection($terms)->resolve(),
            'members' => $members,
            'content' => $this->content->aboutBoard($locale),
        ];
    }

    private function positionWeight(BoardMember $member): int
    {
        $position = $member->position;

        return $position instanceof BoardPosition ? $position->weight() : BoardPosition::member->weight();
    }
}
