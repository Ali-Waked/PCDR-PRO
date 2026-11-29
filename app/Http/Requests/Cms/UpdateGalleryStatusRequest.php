<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\User;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateGalleryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && app(CmsAccess::class)->allows($user, 'homepage.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:draft,published'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'status' => __('ui.gallery_publication'),
        ];
    }
}
