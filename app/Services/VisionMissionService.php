<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\WebsiteOrganization;
use Illuminate\Support\Facades\DB;

/**
 * Single read/write boundary for the shared Vision and Mission copy.
 *
 * The content lives in the existing WebsiteOrganization translations, which
 * are also used by the About page and the homepage About tabs. This service
 * seeds missing rows with the exact published frontend copy and never
 * overwrites values an administrator has already saved.
 */
final class VisionMissionService
{
    public function __construct(private readonly HomepageService $homepage) {}

    /**
     * Seed the shared identity record once. Existing rows are untouched.
     */
    public function initialize(): WebsiteOrganization
    {
        $organization = DB::transaction(function (): WebsiteOrganization {
            $organization = WebsiteOrganization::query()->firstOrCreate([]);

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $locale = (string) $locale;

                $organization->translations()->firstOrCreate(
                    ['locale' => $locale],
                    $this->defaults($locale),
                );
            }

            return $organization;
        });

        $this->homepage->flush();

        return $organization->load('translations');
    }

    /**
     * Safe administrative form values. This never initializes or writes.
     *
     * @return array<string, array{vision: string|null, mission: string|null}>
     */
    public function translations(): array
    {
        $organization = WebsiteOrganization::query()->with('translations')->first();

        $result = [];
        foreach (config('website.locales', ['ar', 'en']) as $locale) {
            $locale = (string) $locale;
            $translation = $organization?->translations->firstWhere('locale', $locale);

            $result[$locale] = [
                'vision' => $translation?->vision,
                'mission' => $translation?->mission,
            ];
        }

        return $result;
    }

    /**
     * Public payload. Values come only from the database; there is no hidden
     * configuration fallback on the Vision & Mission page.
     *
     * @return array{vision: array{title: string|null, body: string|null}, mission: array{title: string|null, body: string|null}}
     */
    public function payload(string $locale): array
    {
        $organization = WebsiteOrganization::query()->with('translations')->first();
        $translation = $organization?->translations->firstWhere('locale', $locale);

        return [
            'vision' => [
                'title' => $translation?->vision_title,
                'body' => $translation?->vision,
            ],
            'mission' => [
                'title' => $translation?->mission_title,
                'body' => $translation?->mission,
            ],
        ];
    }

    /**
     * @param  array{translations: array<string, array{vision: string, mission: string}>}  $data
     */
    public function update(array $data): WebsiteOrganization
    {
        $organization = DB::transaction(function () use ($data): WebsiteOrganization {
            $organization = WebsiteOrganization::query()->firstOrCreate([]);

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $locale = (string) $locale;
                $values = $data['translations'][$locale] ?? null;
                if (! is_array($values)) {
                    continue;
                }

                $organization->translations()->updateOrCreate(['locale' => $locale], [
                    'vision' => $values['vision'],
                    'mission' => $values['mission'],
                ]);
            }

            return $organization;
        });

        $this->homepage->flush();

        return $organization->fresh()->load('translations');
    }

    /**
     * Exact copy that was rendered by the public frontend before this feature.
     *
     * @return array<string, string|null>
     */
    private function defaults(string $locale): array
    {
        return [
            'title' => config('website.name.'.$locale),
            'description' => config('website.description.'.$locale),
            'vision_title' => $locale === 'ar' ? 'رؤيتنا' : 'Our vision',
            'vision' => config('website.vision.'.$locale),
            'mission_title' => $locale === 'ar' ? 'رسالتنا' : 'Our mission',
            'mission' => config('website.mission.'.$locale),
        ];
    }
}
