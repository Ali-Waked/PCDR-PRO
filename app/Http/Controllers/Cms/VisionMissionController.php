<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\UpdateVisionMissionRequest;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Services\AuditService;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\VisionMissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class VisionMissionController extends Controller
{
    public function __construct(
        private readonly VisionMissionService $content,
        private readonly AuditService $audit,
        private readonly HomepageService $homepage,
    ) {}

    private function authorize(): void
    {
        $user = auth()->user();

        abort_unless($user !== null && app(CmsAccess::class)->allows($user, 'homepage.update'), 403);
    }

    public function edit(string $locale): Response
    {
        $this->authorize();
        $this->content->initialize();

        return Inertia::render('Cms/VisionMission/Edit', [
            'translations' => $this->content->translations(),
            'principles' => $this->principlesPayload(),
            'locales' => (array) config('website.locales', ['ar', 'en']),
        ]);
    }

    public function update(string $locale, UpdateVisionMissionRequest $request): RedirectResponse
    {
        $this->authorize();

        /** @var array{translations: array<string, array{vision: string, mission: string}>} $validated */
        $validated = $request->validated();
        $before = $this->content->translations();
        $organization = $this->content->update($validated);
        $after = $this->content->translations();

        $this->audit->record('cms.vision_mission.update', 'website_organization', (string) $organization->id, $before, $after, [
            'locale' => $locale,
            'description' => 'Vision and Mission updated',
        ]);

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }

    public function storePrinciple(string $locale, Request $request): RedirectResponse
    {
        $this->authorize();
        $validated = $this->validatePrinciple($request);
        $section = $this->aboutSection();

        $item = DB::transaction(function () use ($section, $validated): HomepageSectionItem {
            $maxOrder = (int) HomepageSectionItem::query()
                ->where('homepage_section_id', $section->id)
                ->where('item_key', 'like', 'value-%')
                ->max('sort_order');

            $item = HomepageSectionItem::query()->create([
                'homepage_section_id' => $section->id,
                'item_type' => 'inline',
                'item_key' => 'value-temp-'.uniqid('', true),
                'tab' => 'mission',
                'is_published' => (bool) ($validated['is_published'] ?? true),
                'sort_order' => $maxOrder + 1,
            ]);
            $item->update(['item_key' => 'value-'.$item->id]);

            foreach ((array) config('website.locales', ['ar', 'en']) as $loc) {
                $loc = (string) $loc;
                $title = trim((string) ($validated['translations'][$loc]['title'] ?? ''));
                $item->translations()->updateOrCreate(['locale' => $loc], [
                    'title' => $title,
                    'label' => $title,
                ]);
            }

            return $item;
        });

        $this->audit->record('cms.vision_mission.principle.created', 'homepage_section_item', (string) $item->id, null, [
            'item_key' => $item->item_key,
        ]);
        $this->homepage->flush();
        $this->flushPrinciplesCache();

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }

    public function updatePrinciple(string $locale, Request $request, HomepageSectionItem $homepageSectionItem): RedirectResponse
    {
        $this->authorize();
        $item = $this->resolvePrinciple($homepageSectionItem);
        $validated = $this->validatePrinciple($request);

        DB::transaction(function () use ($item, $validated): void {
            $item->update([
                'is_published' => (bool) ($validated['is_published'] ?? $item->is_published),
                'tab' => 'mission',
            ]);

            foreach ((array) config('website.locales', ['ar', 'en']) as $loc) {
                $loc = (string) $loc;
                $title = trim((string) ($validated['translations'][$loc]['title'] ?? ''));
                $item->translations()->updateOrCreate(['locale' => $loc], [
                    'title' => $title,
                    'label' => $title,
                ]);
            }
        });

        $this->audit->record('cms.vision_mission.principle.updated', 'homepage_section_item', (string) $item->id);
        $this->homepage->flush();
        $this->flushPrinciplesCache();

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }

    public function destroyPrinciple(string $locale, HomepageSectionItem $homepageSectionItem): RedirectResponse
    {
        $this->authorize();
        $item = $this->resolvePrinciple($homepageSectionItem);
        $id = (string) $item->id;
        $item->delete();
        $this->audit->record('cms.vision_mission.principle.deleted', 'homepage_section_item', $id);
        $this->homepage->flush();
        $this->flushPrinciplesCache();

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }

    public function togglePrinciple(string $locale, Request $request, HomepageSectionItem $homepageSectionItem): RedirectResponse
    {
        $this->authorize();
        $item = $this->resolvePrinciple($homepageSectionItem);
        $validated = $request->validate([
            'is_published' => ['required', 'boolean'],
        ]);
        $item->update(['is_published' => (bool) $validated['is_published']]);
        $this->audit->record('cms.vision_mission.principle.toggled', 'homepage_section_item', (string) $item->id, null, [
            'is_published' => (bool) $item->is_published,
        ]);
        $this->homepage->flush();
        $this->flushPrinciplesCache();

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }

    public function reorderPrinciples(string $locale, Request $request): RedirectResponse
    {
        $this->authorize();
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*.id' => ['required', 'integer', 'distinct'],
            'order.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);
        $sectionIds = HomepageSection::query()
            ->whereIn('key', ['about', 'vision_mission'])
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($validated, $sectionIds): void {
            foreach ($validated['order'] as $row) {
                HomepageSectionItem::query()
                    ->where('id', (int) $row['id'])
                    ->whereIn('homepage_section_id', $sectionIds)
                    ->where('item_key', 'like', 'value-%')
                    ->update(['sort_order' => (int) $row['sort_order']]);
            }
        });

        $about = $this->aboutSection();
        $this->audit->record('cms.vision_mission.principles.reordered', 'homepage_section', (string) $about->id);
        $this->homepage->flush();
        $this->flushPrinciplesCache();

        return back()->with('flash', ['success' => __('website.cms.saved', [], $locale)]);
    }


    private function flushPrinciplesCache(): void
    {
        foreach ((array) config('website.locales', ['ar', 'en']) as $locale) {
            Cache::forget('public.principles.'.(string) $locale);
        }
    }
    /**
     * @return list<array<string, mixed>>
     */
    private function principlesPayload(): array
    {
        $sectionIds = HomepageSection::query()
            ->whereIn('key', ['about', 'vision_mission'])
            ->pluck('id', 'key');

        $query = HomepageSectionItem::query()
            ->whereIn('homepage_section_id', $sectionIds->values()->all())
            ->where('item_key', 'like', 'value-%')
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id');

        return $query->get()
            ->map(function (HomepageSectionItem $item): array {
                $translations = [];
                foreach ((array) config('website.locales', ['ar', 'en']) as $loc) {
                    $loc = (string) $loc;
                    $t = $item->translations->firstWhere('locale', $loc);
                    $translations[$loc] = [
                        'title' => (string) ($t?->title ?? $t?->label ?? ''),
                    ];
                }

                return [
                    'id' => (int) $item->id,
                    'item_key' => (string) $item->item_key,
                    'is_published' => (bool) $item->is_published,
                    'sort_order' => (int) $item->sort_order,
                    'translations' => $translations,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{translations: array<string, array{title: string}>, is_published?: bool}
     */
    private function validatePrinciple(Request $request): array
    {
        return $request->validate([
            'translations' => ['required', 'array'],
            'translations.ar.title' => ['required', 'string', 'max:500'],
            'translations.en.title' => ['required', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
    }

    private function resolvePrinciple(HomepageSectionItem $item): HomepageSectionItem
    {
        $sectionIds = HomepageSection::query()
            ->whereIn('key', ['about', 'vision_mission'])
            ->pluck('id')
            ->all();
        if (! in_array((int) $item->homepage_section_id, array_map('intval', $sectionIds), true)
            || ! str_starts_with((string) $item->item_key, 'value-')) {
            throw ValidationException::withMessages(['principle' => 'Invalid principle.']);
        }

        return $item;
    }

    private function aboutSection(): HomepageSection
    {
        $section = HomepageSection::query()->where('key', 'about')->first();
        abort_if($section === null, 404);

        return $section;
    }
}
