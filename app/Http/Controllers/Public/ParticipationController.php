<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Services\InquiryMailService;
use App\Services\NotificationDispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class ParticipationController extends PublicController
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly InquiryMailService $mail,
    ) {}

    public function index(string $locale): Response
    {
        $this->assertPageVisible('participate');

        $ar = $locale === 'ar';

        $opportunities = VolunteerOpportunity::query()
            ->with('translations')
            ->publiclyVisible()
            ->orderBy('display_order')
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->limit(30)
            ->get()
            ->map(fn (VolunteerOpportunity $opportunity): array => $this->serialize($opportunity, $locale))
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();

        return Inertia::render('Public/Participation/Index', [
            'page' => [
                'eyebrow' => $ar ? 'المشاركة المجتمعية' : 'Community Participation',
                'title' => $ar ? 'التطوع والمشاركة' : 'Volunteering & Participation',
                'lead' => $ar
                    ? 'نرحب بطاقات المجتمع للمساهمة في الاستجابة الإنسانية والبرامج المجتمعية. تُعلن فرص التطوع المعتمدة هنا، ويمكن التقديم مباشرة عبر النموذج.'
                    : 'We welcome community energy to support humanitarian response and community programs. Approved volunteer opportunities are announced here, and you can apply directly through the form.',
            ],
            'opportunities' => $opportunities,
            'hasOpenOpportunities' => collect($opportunities)->contains(fn (array $item): bool => $item['isOpen']),
            'meta' => $this->pageSeo(
                $locale,
                'participate',
                $ar ? 'التطوع والمشاركة' : 'Volunteering & Participation',
                $ar ? 'فرص التطوع والمشاركة المجتمعية.' : 'Volunteer and community participation opportunities.',
                "{$locale}/participate",
            ),
        ]);
    }

    public function show(string $locale, string $opportunity): Response
    {
        $this->assertPageVisible('participate');

        $record = $this->resolveOpportunity($locale, $opportunity);
        $item = $this->serialize($record, $locale, true);
        abort_if(blank($item['title']), 404);

        return Inertia::render('Public/Participation/Show', [
            'record' => $item,
            'ageGroups' => $this->ageGroups($locale),
            'meta' => $this->pageSeo(
                $locale,
                'participate',
                (string) $item['title'],
                $item['summary'] ?: $item['title'],
                "{$locale}/participate/{$opportunity}",
            ),
        ]);
    }

    public function apply(Request $request, string $locale, string $opportunity): RedirectResponse
    {
        $this->assertPageVisible('participate');

        $record = $this->resolveOpportunity($locale, $opportunity);

        if (! $record->isOpen()) {
            throw ValidationException::withMessages([
                'opportunity' => $locale === 'ar'
                    ? 'انتهى موعد التقديم على هذه الفرصة.'
                    : 'The application deadline for this opportunity has passed.',
            ]);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:120'],
            'age_group' => ['nullable', 'string', 'max:40'],
            'availability' => ['nullable', 'string', 'max:190'],
            'motivation' => ['required', 'string', 'min:20', 'max:5000'],
            'consent' => ['accepted'],
        ]);

        $application = DB::transaction(function () use ($data, $record, $locale): VolunteerApplication {
            $application = new VolunteerApplication;
            $application->fill([
                'volunteer_opportunity_id' => $record->getKey(),
                'locale' => $locale,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'city' => $data['city'] ?? null,
                'age_group' => $data['age_group'] ?? null,
                'availability' => $data['availability'] ?? null,
                'motivation' => $data['motivation'],
                'consent_at' => now(),
                'status' => VolunteerApplication::STATUS_NEW,
            ]);
            $application->save();

            return $application;
        });

        try {
            $this->notifications->volunteerApplicationReceived((int) $application->getKey());
        } catch (\Throwable $exception) {
            Log::warning('Volunteer application notification failed.', [
                'application_id' => $application->getKey(),
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            $opportunityTitle = $record->translate($locale)?->title
                ?? $record->translate(config('app.fallback_locale', 'ar'))?->title
                ?? ('#'.$record->getKey());
            $applicationUrl = route('cms.volunteer-applications.show', [
                'locale' => config('website.default_locale', 'ar'),
                'application' => $application->getKey(),
            ]);
            $this->mail->sendVolunteerApplicationNotification(
                $application,
                (string) $opportunityTitle,
                $applicationUrl,
            );
        } catch (\Throwable $exception) {
            Log::warning('Volunteer application email notification failed.', [
                'application_id' => $application->getKey(),
                'error' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('public.volunteer.show', ['locale' => $locale, 'opportunity' => $record->getKey()])
            ->with(
                'success',
                $locale === 'ar'
                    ? 'تم استلام طلبك بنجاح. رقم المرجع: '.$application->reference
                    : 'Your application was received successfully. Reference: '.$application->reference,
            );
    }

    private function resolveOpportunity(string $locale, string $key): VolunteerOpportunity
    {
        /** @var VolunteerOpportunity|null $record */
        $record = VolunteerOpportunity::query()
            ->with('translations')
            ->publiclyVisible()
            ->where(function (Builder $query) use ($key, $locale): void {
                $query->whereKey($key)
                    ->orWhereHas('translations', fn (Builder $translation): Builder => $translation
                        ->where('locale', $locale)
                        ->where('slug', $key));
            })
            ->first();

        abort_if($record === null, 404);

        return $record;
    }

    /**
     * @return array<string,mixed>
     */
    private function serialize(VolunteerOpportunity $opportunity, string $locale, bool $full = false): array
    {
        $translation = $opportunity->translate($locale);

        return [
            'id' => $opportunity->getKey(),
            'title' => $translation?->title,
            'slug' => $translation?->slug,
            'summary' => $translation?->summary,
            'description' => $full ? $translation?->description : null,
            'requirements' => $full ? $translation?->requirements : null,
            'location' => $opportunity->location,
            'commitment' => $opportunity->commitment,
            'deadline' => $opportunity->deadline?->toDateString(),
            'slots' => $opportunity->slots,
            'isRemote' => (bool) $opportunity->is_remote,
            'isOpen' => $opportunity->isOpen(),
            'url' => route('public.volunteer.show', [
                'locale' => $locale,
                'opportunity' => $translation?->slug ?: $opportunity->getKey(),
            ]),
        ];
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    private function ageGroups(string $locale): array
    {
        $ar = $locale === 'ar';

        return [
            ['value' => 'under_18', 'label' => $ar ? 'أقل من 18' : 'Under 18'],
            ['value' => '18_24', 'label' => $ar ? '18 - 24' : '18 - 24'],
            ['value' => '25_34', 'label' => $ar ? '25 - 34' : '25 - 34'],
            ['value' => '35_44', 'label' => $ar ? '35 - 44' : '35 - 44'],
            ['value' => '45_54', 'label' => $ar ? '45 - 54' : '45 - 54'],
            ['value' => '55_plus', 'label' => $ar ? '55 فأكثر' : '55+'],
        ];
    }
}
