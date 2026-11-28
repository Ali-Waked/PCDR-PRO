<?php

declare(strict_types=1);

use App\Models\EmailTemplate;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** @var list<string> */
    private const TEMPLATE_KEYS = ['complaint_confirmation', 'contact_confirmation'];

    public function up(): void
    {
        $sortOrder = (int) (EmailTemplate::query()->max('sort_order') ?? 0);

        foreach (self::TEMPLATE_KEYS as $key) {
            $definitions = (array) config('email.default_templates.'.$key, []);

            if ($definitions === []) {
                continue;
            }

            $template = EmailTemplate::query()->firstOrCreate(
                ['key' => $key],
                ['is_active' => true, 'sort_order' => ++$sortOrder],
            );

            foreach ((array) config('website.locales', ['ar', 'en']) as $locale) {
                $values = (array) ($definitions[$locale] ?? []);

                if ($values === []) {
                    continue;
                }

                $template->translations()->updateOrCreate(['locale' => $locale], [
                    'name' => (string) ($values['name'] ?? $key),
                    'description' => $values['description'] ?? null,
                    'subject' => (string) ($values['subject'] ?? ''),
                    'body' => (string) ($values['body'] ?? ''),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TEMPLATE_KEYS as $key) {
            $template = EmailTemplate::query()->where('key', $key)->first();

            if ($template === null) {
                continue;
            }

            $template->translations()->delete();
            $template->delete();
        }
    }
};
