<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Services\AchievementService;
use App\Services\HomepageService;
use App\Services\PublicationsService;
use Inertia\Inertia;
use Inertia\Response;

final class HomeController extends PublicController
{
    public function __invoke(string $locale, HomepageService $homepage, AchievementService $achievements, PublicationsService $publications): Response
    {
        $this->assertPageVisible('home');

        $sections = $homepage->sections($locale);
        $knowledgeCenterVisible = collect($sections)->contains(
            static fn (array $section): bool => ($section['key'] ?? null) === 'knowledge_center'
        );

        return Inertia::render('Public/Home', [
            'sections' => $sections,
            'achievements' => $achievements->homepagePayload($locale),
            'knowledgeCenter' => $knowledgeCenterVisible ? $publications->homepage($locale) : null,
            'meta' => $this->pageSeo(
                $locale,
                'home',
                (string) config("website.slogan.{$locale}"),
                (string) config("website.description.{$locale}", ''),
                path: "{$locale}",
            ),
        ]);
    }
}
