<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\UpdateVisionMissionRequest;
use App\Services\AuditService;
use App\Services\CmsAccess;
use App\Services\VisionMissionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class VisionMissionController extends Controller
{
    public function __construct(
        private readonly VisionMissionService $content,
        private readonly AuditService $audit,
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
}
