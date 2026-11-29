<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateVisionMissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(CmsAccess::class)->allows($user, 'homepage.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'translations' => ['required', 'array', 'min:1'],
        ];

        foreach (config('website.locales', ['ar', 'en']) as $locale) {
            $locale = (string) $locale;
            $rules['translations.'.$locale] = ['required', 'array'];
            $rules['translations.'.$locale.'.vision'] = ['required', 'string', 'max:10000'];
            $rules['translations.'.$locale.'.mission'] = ['required', 'string', 'max:10000'];
        }

        return $rules;
    }
}
