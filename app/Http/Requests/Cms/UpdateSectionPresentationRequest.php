<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateSectionPresentationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(CmsAccess::class)->allows($user, 'homepage.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'display_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.ticker_label' => ['nullable', 'string', 'max:120'],
            'translations.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @param Validator<mixed> $validator */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $key = (string) $this->route('section');
            $definition = config('cms_structure.sections.'.$key);
            $allowed = is_array($definition) && in_array(($definition['content'] ?? ''), ['announcements', 'programs'], true);

            if (! $allowed) {
                $validator->errors()->add('section', 'This section does not manage presentation labels.');
            }
        });
    }
}
