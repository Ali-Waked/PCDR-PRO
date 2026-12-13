<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\GalleryAlbum;
use App\Models\Media;
use App\Models\User;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveGalleryAlbumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && app(CmsAccess::class)->allows($user, 'homepage.update')
            && app(CmsAccess::class)->allows($user, 'media.view');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'translations' => ['required', 'array'],
            'translations.ar.title' => ['required', 'string', 'max:255'],
            'translations.en.title' => ['required', 'string', 'max:255'],
            'translations.ar.short_description' => ['required', 'string', 'max:500'],
            'translations.en.short_description' => ['required', 'string', 'max:500'],
            'event_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', 'in:draft,published'],
            'category' => ['nullable', 'string', Rule::in(GalleryAlbum::categoryValues())],
            'media_format' => ['nullable', 'string', Rule::in(GalleryAlbum::formatValues())],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'images' => ['required', 'array', 'min:1', 'max:50'],
            'images.*' => ['required', 'integer', 'distinct', 'exists:media,id'],
            'cover_media_id' => ['required', 'integer', 'exists:media,id'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'translations' => __('ui.gallery_album_information'),
            'translations.ar.title' => __('ui.gallery_arabic_title'),
            'translations.en.title' => __('ui.gallery_english_title'),
            'translations.ar.short_description' => __('ui.gallery_arabic_description'),
            'translations.en.short_description' => __('ui.gallery_english_description'),
            'event_date' => __('ui.gallery_event_date'),
            'status' => __('ui.gallery_publication'),
            'category' => __('ui.gallery_category'),
            'media_format' => __('ui.gallery_media_format'),
            'display_order' => __('ui.gallery_display_order'),
            'images' => __('ui.gallery_album_images'),
            'cover_media_id' => __('ui.gallery_cover_image'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'images.*.distinct' => __('validation.gallery_images_duplicate'),
            'cover_media_id.in' => __('validation.gallery_cover_not_in_album'),
        ];
    }

    /** @param Validator<mixed> $validator */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $imageIds = array_values(array_unique(array_map('intval', (array) $this->input('images', []))));
            $coverMediaId = (int) $this->input('cover_media_id', 0);

            if (! in_array($coverMediaId, $imageIds, true)) {
                $validator->errors()->add('cover_media_id', __('validation.gallery_cover_not_in_album'));

                return;
            }

            $authorizedImages = Media::query()
                ->images()
                ->public()
                ->whereIn('id', $imageIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if (count($authorizedImages) !== count($imageIds)) {
                $validator->errors()->add('images', __('validation.gallery_images_invalid'));
            }
        });
    }
}
