<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Enums\ContentStatus;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Validation\Rule;

#[FailOnUnknownFields]
final class PillarRequest extends ContentRequest
{
    protected string $permission = 'pillars.update';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ContentStatus::Draft->value, ContentStatus::Published->value])],
            'display_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'translations' => ['required', 'array'],
            'translations.ar' => ['required', 'array'],
            'translations.ar.title' => ['required', 'string', 'max:255'],
            'translations.ar.description' => ['nullable', 'string', 'max:10000'],
            'translations.en' => ['required', 'array'],
            'translations.en.title' => ['required', 'string', 'max:255'],
            'translations.en.description' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => __('website.ui.cms_goals_page.validation.status_required'),
            'status.in' => __('website.ui.cms_goals_page.validation.status_invalid'),
            'display_order.required' => __('website.ui.cms_goals_page.validation.order_required'),
            'display_order.integer' => __('website.ui.cms_goals_page.validation.order_integer'),
            'translations.ar.required' => __('website.ui.cms_goals_page.validation.locale_required'),
            'translations.en.required' => __('website.ui.cms_goals_page.validation.locale_required'),
            'translations.ar.title.required' => __('website.ui.cms_goals_page.validation.title_required'),
            'translations.en.title.required' => __('website.ui.cms_goals_page.validation.title_required'),
            'translations.ar.title.max' => __('website.ui.cms_goals_page.validation.title_max'),
            'translations.en.title.max' => __('website.ui.cms_goals_page.validation.title_max'),
            'translations.ar.description.max' => __('website.ui.cms_goals_page.validation.description_max'),
            'translations.en.description.max' => __('website.ui.cms_goals_page.validation.description_max'),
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

            foreach (['title', 'description'] as $field) {
                if (array_key_exists($field, $translations[$locale]) && is_string($translations[$locale][$field])) {
                    $translations[$locale][$field] = trim($translations[$locale][$field]);
                }
            }
        }

        $this->merge(['translations' => $translations]);
    }
}
