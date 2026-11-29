<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

final class SuccessStoryRequest extends EditorialContentRequest
{
    protected string $permission = 'homepage.update';

    protected string $createPermission = 'homepage.update';

    /** @var list<string> */
    protected array $extraFields = ['cover_media_id', 'is_featured'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'cover_media_id' => ['nullable', 'exists:media,id'],
            'is_featured' => ['boolean'],
        ]);
    }
}
