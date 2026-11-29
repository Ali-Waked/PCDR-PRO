<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\User;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class MediaPickerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && app(CmsAccess::class)->allows($user, 'media.view');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'in:image,document'],
            'sort' => ['nullable', 'string', 'in:newest,oldest,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:24'],
            'page' => ['nullable', 'integer', 'min:1'],
            'album_id' => ['nullable', 'integer', 'min:1', 'exists:homepage_section_items,id'],
            'album_filter' => ['nullable', 'string', 'in:all,attached,available'],
            'gallery_album_id' => ['nullable', 'integer', 'min:1', 'exists:gallery_albums,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.in' => 'Select a supported media type.',
            'sort.in' => 'Select a supported sort order.',
            'per_page.max' => 'The media picker can show at most 24 records at a time.',
            'album_filter.in' => 'Select a supported gallery filter.',
            'gallery_album_id.exists' => 'Select a valid photo album.',
        ];
    }
}
