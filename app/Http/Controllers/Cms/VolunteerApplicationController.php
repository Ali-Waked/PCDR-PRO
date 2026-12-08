<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Cms\Concerns\AuthorizesCmsResource;
use App\Http\Controllers\Controller;
use App\Models\VolunteerApplication;
use App\Services\CmsAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class VolunteerApplicationController extends Controller
{
    use AuthorizesCmsResource;

    public function index(Request $request): Response
    {
        $this->authorizeCms('volunteer_applications.view');

        $locale = app()->getLocale();
        $status = $request->string('status')->toString() ?: null;
        $search = trim($request->string('q')->toString());

        if ($status !== null && ! in_array($status, VolunteerApplication::statuses(), true)) {
            $status = null;
        }

        $items = VolunteerApplication::query()
            ->with(['opportunity.translations', 'reviewer'])
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $needle = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function (Builder $inner) use ($needle): void {
                    $inner->where('full_name', 'like', $needle)
                        ->orWhere('email', 'like', $needle)
                        ->orWhere('phone', 'like', $needle)
                        ->orWhere('reference', 'like', $needle);
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (VolunteerApplication $application): array => [
                'id' => $application->id,
                'reference' => $application->reference,
                'fullName' => $application->full_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'status' => $application->status,
                'statusLabel' => $this->statusLabel($application->status, $locale),
                'opportunity' => $application->opportunity?->translate($locale)?->title,
                'createdAt' => $application->created_at?->toDateString(),
            ]);

        return Inertia::render('Cms/VolunteerApplications/Index', [
            'items' => $items,
            'statuses' => $this->statusOptions($locale),
            'filters' => ['status' => $status, 'q' => $search !== '' ? $search : null],
            'can' => [
                'update' => $this->allows('volunteer_applications.update'),
                'delete' => $this->allows('volunteer_applications.delete'),
            ],
        ]);
    }

    public function show(string $locale, string $application): Response
    {
        $this->authorizeCms('volunteer_applications.view');

        $record = VolunteerApplication::query()
            ->with(['opportunity.translations', 'reviewer'])
            ->findOrFail($application);

        $locale = app()->getLocale();
        $opening = $record->opportunity?->translate($locale)
            ?? $record->opportunity?->translate(config('website.default_locale', 'ar'));

        return Inertia::render('Cms/VolunteerApplications/Show', [
            'application' => [
                'id' => $record->id,
                'reference' => $record->reference,
                'fullName' => $record->full_name,
                'email' => $record->email,
                'phone' => $record->phone,
                'city' => $record->city,
                'ageGroup' => $record->age_group,
                'availability' => $record->availability,
                'motivation' => $record->motivation,
                'locale' => $record->locale,
                'status' => $record->status,
                'statusLabel' => $this->statusLabel($record->status, $locale),
                'internalNote' => $record->internal_note,
                'consentAt' => $record->consent_at?->toIso8601String(),
                'createdAt' => $record->created_at?->toIso8601String(),
                'reviewedAt' => $record->reviewed_at?->toIso8601String(),
                'reviewer' => $record->reviewer?->name,
                'opportunity' => $opening?->title,
            ],
            'statuses' => $this->statusOptions($locale),
            'can' => [
                'update' => $this->allows('volunteer_applications.update'),
                'delete' => $this->allows('volunteer_applications.delete'),
            ],
        ]);
    }

    public function update(Request $request, string $locale, string $application): RedirectResponse
    {
        $this->authorizeCms('volunteer_applications.update');

        $record = VolunteerApplication::query()->findOrFail($application);

        $data = $request->validate([
            'status' => ['required', Rule::in(VolunteerApplication::statuses())],
            'internalNote' => ['nullable', 'string', 'max:5000'],
        ]);

        $previous = $record->status;

        $record->status = $data['status'];
        $record->internal_note = $data['internalNote'] ?? null;

        if ($previous !== $data['status']) {
            $record->reviewed_by = $request->user()?->getKey();
            $record->reviewed_at = now();
        }

        $record->save();

        return back()->with('success', 'Application updated.');
    }

    public function destroy(string $locale, string $application): RedirectResponse
    {
        $this->authorizeCms('volunteer_applications.delete');

        VolunteerApplication::query()->findOrFail($application)->delete();

        return redirect()->route('cms.volunteer-applications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Application deleted.');
    }

    private function allows(string $permission): bool
    {
        $user = auth()->user();

        return $user !== null && app(CmsAccess::class)->allows($user, $permission);
    }

    private function statusLabel(string $status, string $locale): string
    {
        return match ($status) {
            VolunteerApplication::STATUS_NEW => $locale === 'ar' ? 'جديد' : 'New',
            VolunteerApplication::STATUS_REVIEWING => $locale === 'ar' ? 'قيد المراجعة' : 'Reviewing',
            VolunteerApplication::STATUS_ACCEPTED => $locale === 'ar' ? 'مقبول' : 'Accepted',
            VolunteerApplication::STATUS_DECLINED => $locale === 'ar' ? 'مرفوض' : 'Declined',
            VolunteerApplication::STATUS_ARCHIVED => $locale === 'ar' ? 'مؤرشف' : 'Archived',
            default => $status,
        };
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    private function statusOptions(string $locale): array
    {
        return array_map(
            fn (string $status): array => ['value' => $status, 'label' => $this->statusLabel($status, $locale)],
            VolunteerApplication::statuses(),
        );
    }
}
