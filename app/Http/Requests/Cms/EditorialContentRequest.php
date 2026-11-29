<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Enums\ContentStatus;
use App\Support\RichText;
use Illuminate\Support\Str;

/**
 * Strict boundary for the rebuilt editorial modules.
 *
 * Only canonical bilingual fields are accepted. Legacy aliases remain
 * readable for older integrations and tests, but they are normalized into the
 * canonical payload before validation and never leak into the editor.
 */
abstract class EditorialContentRequest extends ContentRequest
{
    /**
     * Legacy translation fields kept for older integrations. They are never
     * shown in the rebuilt bilingual editor.
     *
     * @var list<string>
     */
    protected array $extraTranslationFields = [];

    /**
     * Module-specific top-level fields accepted by the rebuilt editor. Anything
     * outside this list is dropped before validation so a client cannot smuggle
     * legacy columns into an authoritative editorial record.
     *
     * @var list<string>
     */
    protected array $extraFields = [];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:'.implode(',', ContentStatus::values())],
            'published_at' => ['nullable', 'date'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'translations' => ['required', 'array'],
            'translations.ar' => ['required', 'array'],
            'translations.en' => ['required', 'array'],
            'translations.*.slug' => ['nullable', 'string', 'max:180', 'regex:/^[^\s\/]+$/u'],
            'translations.ar.title' => ['required', 'string', 'max:255'],
            'translations.ar.short_description' => ['required', 'string', 'max:1000'],
            'translations.ar.content' => ['required', 'string', 'max:100000'],
            'translations.en.title' => ['required', 'string', 'max:255'],
            'translations.en.short_description' => ['required', 'string', 'max:1000'],
            'translations.en.content' => ['required', 'string', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = [];

        foreach (['ar' => 'Arabic', 'en' => 'English'] as $locale => $label) {
            $messages["translations.{$locale}.title.required"] = "{$label} title is required.";
            $messages["translations.{$locale}.title.string"] = "{$label} title must be text.";
            $messages["translations.{$locale}.title.max"] = "{$label} title is too long.";
            $messages["translations.{$locale}.short_description.required"] = "{$label} short description is required.";
            $messages["translations.{$locale}.short_description.string"] = "{$label} short description must be text.";
            $messages["translations.{$locale}.short_description.max"] = "{$label} short description is too long.";
            $messages["translations.{$locale}.content.required"] = "{$label} content is required.";
            $messages["translations.{$locale}.content.string"] = "{$label} content must be text.";
            $messages["translations.{$locale}.content.max"] = "{$label} content is too long.";
        }

        return $messages;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $input = $this->canonicalAliases($this->all());
        $allowed = array_merge([
            '_token', '_method', 'status', 'published_at', 'display_order', 'translations',
        ], $this->extraFields);

        $this->replace(array_intersect_key($input, array_flip($allowed)));
    }

    /**
     * Canonicalize aliases without inventing values. Missing required fields
     * are left missing so validation can identify the exact locale and field.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function canonicalAliases(array $input): array
    {
        $aliases = [
            'publication_date' => ['event_date'],
            'strategic_goal_id' => ['strategic_pillar_id'],
            'cover_media_id' => ['featured_image_id'],
            'lifecycle_status' => ['project_status'],
        ];

        foreach ($aliases as $canonical => $legacyNames) {
            if (! $this->hasCanonicalValue($input, $canonical)) {
                foreach ($legacyNames as $legacy) {
                    if (array_key_exists($legacy, $input)) {
                        $input[$canonical] = $input[$legacy];

                        break;
                    }
                }
            }

            foreach ($legacyNames as $legacy) {
                unset($input[$legacy]);
            }
        }

        $translations = $input['translations'] ?? [];
        if (is_array($translations)) {
            foreach ($translations as $locale => $values) {
                if (! is_array($values)) {
                    continue;
                }

                $title = isset($values['title']) ? trim((string) $values['title']) : '';
                $shortDescription = $this->firstPresent($values, ['short_description', 'summary', 'excerpt']);
                $content = $this->firstPresent($values, ['content', 'body', 'description']);

                $canonical = ['title' => $title];
                if ($shortDescription !== null) {
                    $canonical['short_description'] = trim(strip_tags($shortDescription));
                }
                if ($content !== null) {
                    $canonical['content'] = RichText::cleanForStorage($content);
                }

                $slug = $this->firstPresent($values, ['slug']);
                $canonical['slug'] = $slug !== null && trim($slug) !== ''
                    ? trim($slug)
                    : $this->slugify($title, (string) $locale);

                foreach ($this->extraTranslationFields as $field) {
                    if (array_key_exists($field, $values) && ! array_key_exists($field, $canonical)) {
                        $canonical[$field] = $values[$field];
                    }
                }

                $translations[$locale] = $canonical;
            }

            // The editor owns exactly the two configured locales. Extra locale
            // keys cannot be injected through older clients.
            $input['translations'] = array_intersect_key(
                $translations,
                array_flip(config('website.locales', ['ar', 'en'])),
            );
        }

        return $input;
    }

    /** @param  array<string, mixed>  $input */
    private function hasCanonicalValue(array $input, string $key): bool
    {
        return array_key_exists($key, $input) && $input[$key] !== null && $input[$key] !== '';
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $keys
     */
    private function firstPresent(array $values, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $values) && $values[$key] !== null) {
                return (string) $values[$key];
            }
        }

        return null;
    }

    private function slugify(string $title, string $locale): string
    {
        $slug = Str::slug($title, '-', in_array($locale, ['ar', 'en'], true) ? $locale : 'en');

        if ($slug === '') {
            $slug = trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($title)) ?? '', '-');
        }

        return $slug !== '' ? mb_strcut($slug, 0, 180) : 'item';
    }
}
