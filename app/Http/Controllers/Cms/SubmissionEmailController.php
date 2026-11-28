<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Services\AuditService;
use App\Services\CmsAccess;
use App\Services\EmailHtmlSanitizer;
use App\Services\EmailMessagePresenter;
use App\Services\EmailTemplatePreviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Focused CMS surface for the two automated submission confirmations. It edits
 * the same email_templates records used by the general template manager.
 */
final class SubmissionEmailController extends Controller
{
    /** @var array<string, array{type: string, title: string, description: string}> */
    private const WORKFLOWS = [
        'complaint_confirmation' => [
            'type' => 'complaint',
            'title' => 'submission_emails.complaint_title',
            'description' => 'submission_emails.complaint_description',
        ],
        'contact_confirmation' => [
            'type' => 'contact',
            'title' => 'submission_emails.contact_title',
            'description' => 'submission_emails.contact_description',
        ],
    ];

    /** @var list<string> */
    private const VARIABLE_KEYS = ['submitter_name', 'submission_date', 'organization_name', 'submission_type'];

    public function __construct(
        private AuditService $audit,
        private CmsAccess $access,
        private EmailHtmlSanitizer $sanitizer,
        private EmailMessagePresenter $presenter,
        private EmailTemplatePreviewService $previews,
    ) {}

    private function authorize(string $permission): void
    {
        abort_unless(auth()->check() && $this->access->allows(auth()->user(), $permission), 403);
    }

    public function index(string $locale): Response
    {
        $this->authorize('email_templates.view');

        $catalog = $this->previews->variableCatalog($locale);
        $variables = [];

        foreach (self::VARIABLE_KEYS as $key) {
            if (isset($catalog[$key])) {
                $variables[$key] = $catalog[$key];
            }
        }

        $workflows = [];

        foreach (self::WORKFLOWS as $key => $definition) {
            $workflows[] = [
                'key' => $key,
                'type' => $definition['type'],
                'title' => (string) __($definition['title'], [], $locale),
                'description' => (string) __($definition['description'], [], $locale),
                'template' => $this->serialize($this->ensureTemplate($key)),
                'variables' => $variables,
            ];
        }

        $user = auth()->user();

        return Inertia::render('Cms/SubmissionEmails/Index', [
            'workflows' => $workflows,
            'locales' => (array) config('website.locales', ['ar', 'en']),
            'strings' => array_merge(
                (array) __('email_templates', [], $locale),
                (array) __('submission_emails', [], $locale),
            ),
            'can' => [
                'view' => $user !== null && $this->access->allows($user, 'email_templates.view'),
                'update' => $user !== null && $this->access->allows($user, 'email_templates.update'),
            ],
        ]);
    }

    public function update(string $locale, EmailTemplate $template, UpdateEmailTemplateRequest $request): RedirectResponse
    {
        $this->authorize('email_templates.update');
        abort_unless(array_key_exists($template->key, self::WORKFLOWS), 404);

        $validated = $request->validated();

        foreach ($validated['translations'] as $code => $values) {
            if (is_string($values['body'] ?? null)) {
                $values['body'] = $this->cleanBody($values['body']);
            }
            $validated['translations'][$code] = $values;
        }

        $before = $this->snapshot($template);

        DB::transaction(function () use ($template, $validated): void {
            $template->update(['is_active' => (bool) ($validated['is_active'] ?? false)]);
            $this->syncTranslations($template, $validated['translations']);
        });

        $this->audit->record('email_templates.update', 'email_templates', (string) $template->id, $before, $this->snapshot($template->fresh()), extra: [
            'action' => 'submission_email_updated',
            'workflow' => $template->key,
        ]);

        return back()->with('flash', ['success' => (string) __('submission_emails.saved', [], $locale)]);
    }

    /** @return array<string, mixed> */
    private function serialize(EmailTemplate $template): array
    {
        return [
            'id' => $template->id,
            'key' => $template->key,
            'active' => $template->is_active,
            'updatedAt' => $template->updated_at?->toISOString(),
            'translations' => $template->translations->mapWithKeys(fn ($translation) => [
                $translation->locale => [
                    'name' => $translation->name,
                    'description' => $translation->description,
                    'subject' => $translation->subject,
                    'body' => $translation->body,
                ],
            ])->all(),
        ];
    }

    private function ensureTemplate(string $key): EmailTemplate
    {
        $template = EmailTemplate::query()->firstOrCreate(
            ['key' => $key],
            [
                'is_active' => true,
                'sort_order' => (int) (EmailTemplate::query()->max('sort_order') ?? 0) + 1,
            ],
        );
        $defaults = (array) config('email.default_templates.'.$key, []);

        foreach ((array) config('website.locales', ['ar', 'en']) as $locale) {
            $values = (array) ($defaults[$locale] ?? []);

            if ($values === [] || $template->translations->contains('locale', $locale)) {
                continue;
            }

            $template->translations()->create([
                'locale' => $locale,
                'name' => (string) ($values['name'] ?? $key),
                'description' => $values['description'] ?? null,
                'subject' => (string) ($values['subject'] ?? ''),
                'body' => (string) ($values['body'] ?? ''),
            ]);
        }

        return $template->load('translations');
    }

    private function cleanBody(string $body): string
    {
        return $this->presenter->isHtml($body) ? $this->sanitizer->clean($body) : $body;
    }

    /** @param array<string, array<string, mixed>> $translations */
    private function syncTranslations(EmailTemplate $template, array $translations): void
    {
        foreach ($translations as $code => $values) {
            if (! in_array($code, (array) config('website.locales', ['ar', 'en']), true)) {
                continue;
            }

            $template->translations()->updateOrCreate(['locale' => $code], [
                'name' => (string) ($values['name'] ?? $template->key),
                'description' => $values['description'] ?? null,
                'subject' => (string) ($values['subject'] ?? ''),
                'body' => (string) ($values['body'] ?? ''),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(EmailTemplate $template): array
    {
        return [
            'key' => $template->key,
            'is_active' => $template->is_active,
            'translations' => $template->translations->map(fn ($translation) => [
                'locale' => $translation->locale,
                'name' => $translation->name,
                'subject' => $translation->subject,
                'body' => $translation->body,
            ])->all(),
        ];
    }
}
