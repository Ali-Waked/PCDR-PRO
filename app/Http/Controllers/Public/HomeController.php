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

        return Inertia::render('Public/Home', [
            'sections' => $homepage->sections($locale),
            'achievements' => $achievements->homepagePayload($locale),
            'knowledgeCenter' => $publications->homepage($locale),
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
