<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Services\AchievementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AchievementsController extends PublicController
{
    public function __construct(private readonly AchievementService $achievements) {}

    public function __invoke(Request $request, string $locale): Response
    {
        $this->assertPageVisible('about_achievements');

        $requestedYear = $request->integer('year') ?: null;
        $years = $this->achievements->publishedYears();
        $selected = $this->achievements->resolvePublicYear($requestedYear);
        $isAr = str_starts_with($locale, 'ar');

        $title = $isAr ? 'إنجازاتنا بالأرقام' : 'Our Achievements in Numbers';
        $description = $isAr
            ? 'نستعرض أثر برامج الجمعية ومبادراتها في دعم المجتمع، وتعزيز صمود الأسر، وتحسين سبل العيش.'
            : 'We showcase the impact of the association\'s programs and initiatives in supporting the community, strengthening family resilience, and improving livelihoods.';

        return Inertia::render('Public/About/Achievements', [
            'years' => $years->map(fn ($year) => [
                'year' => $year->year,
                'report_type' => $year->report_type,
                'is_default' => (bool) $year->is_default,
            ])->values()->all(),
            'selectedYear' => $selected?->year,
            'requestedYear' => $requestedYear,
            'reportType' => $selected?->report_type,
            'metrics' => $selected?->metrics->map(fn ($metric) => [
                'id' => $metric->getKey(),
                'key' => $metric->key,
                'label' => $isAr ? $metric->label_ar : $metric->label_en,
                'value' => $metric->value,
                'unit' => $isAr ? $metric->unit_ar : $metric->unit_en,
                'description' => $isAr ? $metric->description_ar : $metric->description_en,
                'icon' => $metric->icon,
            ])->values()->all() ?? [],
            'meta' => $this->pageSeo(
                $locale,
                'about_achievements',
                $title,
                $description,
                path: "{$locale}/about/achievements",
            ),
        ]);
    }
}
