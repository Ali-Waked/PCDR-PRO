<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\WebsitePage;
use App\Services\HomepageService;
use App\Services\VisionMissionService;
use Illuminate\Database\Seeder;

/**
 * Seeds the predefined CMS structure: pages, sections and shared identity.
 *
 * The registry is fixed in config/cms_structure.php. Running this seeder never
 * creates arbitrary pages or sections, never overwrites existing visibility
 * choices, and moves legacy inline items into their canonical sections without
 * deleting any content.
 */
final class CmsStructureSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPages();
        $this->seedSections();
        $this->seedOrganization();
        $this->moveLegacyItems();

        app(HomepageService::class)->flush();
    }

    private function seedPages(): void
    {
        foreach (config('cms_structure.pages', []) as $key => $definition) {
            $page = WebsitePage::query()->firstOrNew(['key' => $key]);

            if (! $page->exists) {
                $page->fill([
                    'path' => $definition['path'],
                    'is_enabled' => true,
                    'display_order' => $definition['order'],
                ]);
                $page->save();
            }

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $translation = $page->translations()->firstOrNew(['locale' => $locale]);
                if ($translation->exists) {
                    continue;
                }

                $translation->fill([
                    'name' => $definition['label'][$locale] ?? null,
                    'seo_title' => $definition['label'][$locale] ?? null,
                    'seo_description' => config('website.description.'.$locale),
                ])->save();
            }
        }
    }

    private function seedSections(): void
    {
        $legacyVisionMission = HomepageSection::query()->where('key', 'vision_mission')->first();

        foreach (config('cms_structure.sections', []) as $key => $definition) {
            $section = HomepageSection::query()->firstOrNew(['key' => $key]);

            if (! $section->exists) {
                $enabled = true;
                if (in_array($key, ['vision', 'mission'], true) && $legacyVisionMission !== null) {
                    $enabled = (bool) $legacyVisionMission->is_enabled;
                }

                $section->fill([
                    'page_key' => $definition['page'],
                    'type' => $key,
                    'status' => 'published',
                    'published_at' => now(),
                    'is_enabled' => $enabled,
                    'display_order' => $definition['order'],
                ]);
                $section->save();
            } elseif ((string) $section->page_key !== (string) $definition['page']) {
                $section->update(['page_key' => $definition['page']]);
            }
        }
    }

    private function seedOrganization(): void
    {
        app(VisionMissionService::class)->initialize();
    }

    private function moveLegacyItems(): void
    {
        $this->moveItems('about', 'vision_mission', fn (HomepageSectionItem $item): bool => in_array($item->item_key, ['mission', 'vision'], true));
        $this->moveItems('about', 'objectives', fn (HomepageSectionItem $item): bool => str_starts_with((string) $item->item_key, 'objective-'));
        // Axis items stay in the neutral "areas" homepage section: moving them
        // to the removed Programs-owned section would strip pillar content.
        $this->moveItems('news', 'latest_projects', fn (HomepageSectionItem $item): bool => $item->tab === 'projects'
            || str_starts_with((string) $item->item_key, 'project-'));
    }

    private function moveItems(string $sourceKey, string $targetKey, callable $matches): void
    {
        $source = HomepageSection::query()->where('key', $sourceKey)->first();
        $target = HomepageSection::query()->where('key', $targetKey)->first();

        if ($source === null || $target === null) {
            return;
        }

        $source->items->filter($matches)->each(
            fn (HomepageSectionItem $item) => $item->update(['homepage_section_id' => $target->id]),
        );
    }
}
