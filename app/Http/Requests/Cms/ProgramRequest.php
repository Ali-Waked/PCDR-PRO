<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Enums\ContentStatus;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Validation\Rule;

#[FailOnUnknownFields]
final class ProgramRequest extends ContentRequest
{
    protected string $permission = 'programs.update';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ContentStatus::Draft->value, ContentStatus::Published->value])],
            'display_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'strategic_pillar_id' => ['nullable', 'integer', 'exists:strategic_pillars,id'],
            'cover_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'is_featured' => ['nullable', 'boolean'],
            'translations' => ['required', 'array'],
            'translations.ar' => ['required', 'array'],
            'translations.ar.title' => ['required', 'string', 'max:255'],
            'translations.ar.slug' => ['nullable', 'string', 'max:180'],
            'translations.ar.summary' => ['nullable', 'string', 'max:1000'],
            'translations.ar.objectives' => ['nullable', 'string', 'max:20000'],
            'translations.ar.target_groups' => ['nullable', 'string', 'max:20000'],
            'translations.ar.activities' => ['nullable', 'string', 'max:20000'],
            'translations.ar.expected_results' => ['nullable', 'string', 'max:20000'],
            'translations.ar.seo_title' => ['nullable', 'string', 'max:255'],
            'translations.ar.seo_description' => ['nullable', 'string', 'max:500'],
            'translations.en' => ['required', 'array'],
            'translations.en.title' => ['required', 'string', 'max:255'],
            'translations.en.slug' => ['nullable', 'string', 'max:180'],
            'translations.en.summary' => ['nullable', 'string', 'max:1000'],
            'translations.en.objectives' => ['nullable', 'string', 'max:20000'],
            'translations.en.target_groups' => ['nullable', 'string', 'max:20000'],
            'translations.en.activities' => ['nullable', 'string', 'max:20000'],
            'translations.en.expected_results' => ['nullable', 'string', 'max:20000'],
            'translations.en.seo_title' => ['nullable', 'string', 'max:255'],
            'translations.en.seo_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $translations = $this->input('translations', []);

        if (! is_array($translations)) {
            return;
        }

        foreach (['ar', 'en'] as $locale) {
            if (! isset($translations[$locale]) || ! is_array($translations[$locale])) {
                continue;
            }

            foreach ([
                'title', 'slug', 'summary', 'objectives', 'target_groups',
                'activities', 'expected_results', 'seo_title', 'seo_description',
            ] as $field) {
                if (array_key_exists($field, $translations[$locale]) && is_string($translations[$locale][$field])) {
                    $translations[$locale][$field] = trim($translations[$locale][$field]);
                }
            }
        }

        $this->merge(['translations' => $translations]);
    }
}
