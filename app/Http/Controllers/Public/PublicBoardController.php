<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Services\BoardQueryService;
use App\Services\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PublicBoardController extends PublicController
{
    public function index(string $locale, Request $request, BoardQueryService $boards, Seo $seo): Response
    {
        $this->assertPageVisible('about_board');

        $requestedTerm = $request->integer('term');
        $termId = $requestedTerm > 0 ? $requestedTerm : null;
        $data = $boards->publicIndex($locale, $termId);
        $meta = $this->pageSeo(
            $locale,
            'about_board',
            'مجلس الإدارة',
            'أعضاء مجلس إدارة جمعية العمل التشاركي الذين يشرفون على حوكمتها وتوجيه سياساتها.',
            "{$locale}/about/board",
        );

        $organization = json_decode($seo->organizationJsonLd($meta), true, 512, JSON_THROW_ON_ERROR);
        if (is_array($organization)) {
            $organization['member'] = array_values(array_filter(array_map(
                static fn (array $member): ?array => [
                    '@type' => 'Person',
                    'name' => (string) ($member['name'] ?? ''),
                    'jobTitle' => (string) ($member['role'] ?? ''),
                    'image' => is_array($member['photo'] ?? null) ? ($member['photo']['card'] ?? null) : null,
                ],
                $data['members'],
            ), static fn (?array $person): bool => $person !== null && ($person['name'] ?? '') !== ''));
            $meta['json_ld'] = $organization;
        }

        return Inertia::render('Public/About/Board', [
            'term' => $data['term'],
            'terms' => $data['terms'],
            'members' => $data['members'],
            'content' => [
                ...$data['content'],
                'board' => $data['members'],
            ],
            'meta' => $meta,
        ]);
    }
}
