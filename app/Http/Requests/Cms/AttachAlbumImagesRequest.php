<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\Media;
use App\Models\User;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class AttachAlbumImagesRequest extends FormRequest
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
            'media_ids' => ['required', 'array', 'min:1', 'max:24'],
            'media_ids.*' => ['integer', 'exists:media,id'],
        ];
    }

    /** @param Validator<mixed> $validator */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ids = array_values(array_unique(array_map('intval', (array) $this->input('media_ids'))));
            $valid = Media::query()->images()->public()->whereIn('id', $ids)->count();

            if ($valid !== count($ids)) {
                $validator->errors()->add('media_ids', 'Select public images from the media library.');
            }
        });
    }
}
