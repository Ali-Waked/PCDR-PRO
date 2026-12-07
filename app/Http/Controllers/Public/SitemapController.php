<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Article;
use App\Models\FundingOpportunity;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Models\VolunteerOpportunity;
use App\Services\BoardQueryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;

final class SitemapController
{
    public function __construct(private readonly BoardQueryService $boards) {}

    public function __invoke(): Response
    {
        $locales = (array) config('website.locales', ['ar', 'en']);
        $entries = [];

        $staticPaths = [
            '',
            'about',
            'about/vision',
            'about/objectives',
            'about/achievements',
            'about/board',
            'work-areas',
            'programs',
            'projects',
            'news',
            'reports',
            'information-center',
            'funding-opportunities',
            'success-stories',
            'media',
            'media/news',
            'media/albums',
            'media/stories',
            'partners',
            'participate',
            'contact',
        ];

        foreach ($staticPaths as $path) {
            foreach ($locales as $locale) {
                $suffix = $path === '' ? '' : '/'.$path;
                $loc = url('/'.$locale.$suffix);
                $alternates = '';
                foreach ($locales as $alternate) {
                    $altSuffix = $path === '' ? '' : '/'.$path;
                    $alternates .= '<xhtml:link rel="alternate" hreflang="'.$alternate.'" href="'.e(url('/'.$alternate.$altSuffix)).'"/>';
                }
                $entries[] = '  <url><loc>'.e($loc).'</loc>'.$alternates.'</url>'."\n";
            }
        }

        // Published content details (localized slugs).
        $this->appendTranslatedModel($entries, $locales, Article::class, 'article_id', 'news');
        $this->appendTranslatedModel($entries, $locales, Project::class, 'project_id', 'projects');
        $this->appendTranslatedModel($entries, $locales, Program::class, 'program_id', 'programs');
        $this->appendTranslatedModel($entries, $locales, Publication::class, 'publication_id', 'reports');
        $this->appendTranslatedModel($entries, $locales, FundingOpportunity::class, 'funding_opportunity_id', 'funding-opportunities');
        $this->appendTranslatedModel($entries, $locales, VolunteerOpportunity::class, 'volunteer_opportunity_id', 'participate');

        foreach ($this->boards->sitemapEntries() as $entry) {
            $alternates = '';
            foreach ($entry['alternates'] as $alternate) {
                $alternates .= '<xhtml:link rel="alternate" hreflang="'.e($alternate['hreflang']).'" href="'.e($alternate['href']).'"/>';
            }
            $entries[] = '  <url><loc>'.e($entry['loc']).'</loc><priority>'.e($entry['priority']).'</priority>'.$alternates.'</url>'."\n";
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        $xml .= implode('', $entries);
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }

    /**
     * @param  list<string>  $entries
     * @param  list<string>  $locales
     * @param  class-string<Model>  $model
     */
    private function appendTranslatedModel(array &$entries, array $locales, string $model, string $foreignKey, string $path): void
    {
        $query = $model::query()->published()->with('translations');

        if (in_array($model, [Publication::class, FundingOpportunity::class, VolunteerOpportunity::class], true)) {
            $query->where('is_public', true);
        }

        foreach ($query->get() as $record) {
            $byLocale = [];
            foreach ($locales as $locale) {
                $slug = $record->translations->firstWhere('locale', $locale)?->slug;
                if (is_string($slug) && $slug !== '') {
                    $byLocale[$locale] = $slug;
                }
            }
            foreach ($byLocale as $locale => $slug) {
                $loc = url('/'.$locale.'/'.$path.'/'.$slug);
                $alternates = '';
                foreach ($byLocale as $altLocale => $altSlug) {
                    $alternates .= '<xhtml:link rel="alternate" hreflang="'.$altLocale.'" href="'.e(url('/'.$altLocale.'/'.$path.'/'.$altSlug)).'"/>';
                }
                $entries[] = '  <url><loc>'.e($loc).'</loc>'.$alternates.'</url>'."\n";
            }
        }
    }
}
