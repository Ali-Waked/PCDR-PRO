<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\User;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class ResolveRichTextVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $access = app(CmsAccess::class);

        foreach (['homepage.update', 'news.create', 'news.update', 'projects.create', 'projects.update'] as $permission) {
            if ($access->allows($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url.required' => 'Enter the URL of a supported external video.',
        ];
    }
}
