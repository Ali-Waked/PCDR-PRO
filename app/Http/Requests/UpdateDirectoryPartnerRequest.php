<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ContentStatus;
use App\Models\DirectoryPartner;
use App\Services\CmsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateDirectoryPartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $access = app(CmsAccess::class);

        if ($user === null || ! $access->allows($user, 'directory_partners.update')) {
            return false;
        }

        /** @var DirectoryPartner $partner */
        $partner = $this->route('partner');
        $target = $this->string('status')->toString();
        $currentlyPublished = ContentStatus::valueOf($partner->status) === ContentStatus::Published->value;

        if ($target === ContentStatus::Published->value
            && ! $currentlyPublished
            && ! $access->allows($user, 'directory_partners.publish')) {
            return false;
        }

        if ($target !== ContentStatus::Published->value
            && $currentlyPublished
            && ! $access->allows($user, 'directory_partners.unpublish')) {
            return false;
        }

        if ($this->hasFile('logo') && ! $access->allows($user, 'media.upload')) {
            return false;
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var DirectoryPartner $partner */
        $partner = $this->route('partner');
        $maxKb = (int) config('website.uploads.max_file_size_kb', 10240);
        $allowed = implode(',', (array) config('website.uploads.allowed_image_mimes', []));

        return [
            'logo' => [
                $partner->logo_media_id === null ? 'required' : 'nullable',
                'file', 'image', "max:{$maxKb}", "mimetypes:{$allowed}",
                'dimensions:min_width=64,min_height=32,max_width=4096,max_height=4096',
            ],
            'directory_partner_category_id' => ['nullable', 'integer', 'exists:directory_partner_categories,id'],
            'status' => ['required', 'string', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'logo.required' => (string) __('website.ui.partner_directory.validation.logo.required'),
            'logo.file' => (string) __('website.ui.partner_directory.validation.logo.file'),
            'logo.image' => (string) __('website.ui.partner_directory.validation.logo.image'),
            'logo.mimetypes' => (string) __('website.ui.partner_directory.validation.logo.mimetypes'),
            'logo.max' => (string) __('website.ui.partner_directory.validation.logo.max'),
            'logo.dimensions' => (string) __('website.ui.partner_directory.validation.logo.dimensions'),
        ];
    }
}
