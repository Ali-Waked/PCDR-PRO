<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Models\Article;
use App\Models\DirectoryPartner;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Models\Program;
use App\Models\Project;
use App\Models\StrategicPillar;
use App\Services\CmsAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Throwable;

final class SaveSectionContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(CmsAccess::class)->allows($user, 'homepage.update');
    }

    /**
     * Scheduling is optional. Empty values stay NULL, while supplied dates are
     * expanded to full-day boundaries in the application timezone so the public
     * eligibility check cannot produce off-by-one results.
     */
    public function prepareForValidation(): void
    {
        $timezone = (string) config('app.timezone', 'UTC');

        foreach (['display_start_at' => true, 'display_end_at' => false] as $field => $startOfDay) {
            $value = $this->input($field);

            if ($value === null || $value === '') {
                $this->merge([$field => null]);

                continue;
            }

            if (! is_string($value)) {
                continue;
            }

            try {
                $date = CarbonImmutable::parse($value, $timezone)->setTimezone($timezone);
            } catch (Throwable) {
                // Leave the raw value for the date rule to reject.
                continue;
            }

            $this->merge([
                $field => $startOfDay
                    ? $date->startOfDay()->format('Y-m-d H:i:s')
                    : $date->endOfDay()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'item_key' => ['nullable', 'string', 'max:64'],
            'item_type' => ['required', 'string', 'in:inline,article,project,pillar,program,partner'],
            'item_id' => ['nullable', 'integer', 'min:1'],
            'parent_item_id' => ['nullable', 'integer', 'exists:homepage_section_items,id'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'tab' => ['nullable', 'string', 'max:32'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'motif_key' => ['nullable', 'string', 'max:32'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'album_status' => ['nullable', 'string', 'in:'.implode(',', (array) config('cms.album_statuses', []))],
            'strategic_pillar_id' => ['nullable', 'integer', 'min:1', 'exists:strategic_pillars,id'],
            'display_start_at' => ['nullable', 'date'],
            'display_end_at' => ['nullable', 'date', 'after_or_equal:display_start_at'],
            'numeric_value' => ['nullable', 'numeric'],
            'url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*' => ['array'],
            'translations.*.label' => ['nullable', 'string', 'max:2000'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.alt_text' => ['nullable', 'string', 'max:255'],
            'translations.*.body' => ['nullable', 'string', 'max:10000'],
            'translations.*.summary' => ['nullable', 'string', 'max:2000'],
            'translations.*.display_value' => ['nullable', 'string', 'max:64'],
            'translations.*.url' => ['nullable', 'string', 'max:255'],
            'translations.*.date_label' => ['nullable', 'string', 'max:64'],
            'translations.*.cta_label' => ['nullable', 'string', 'max:120'],
            'translations.*.caption' => ['nullable', 'string', 'max:500'],
            'translations.*.unit' => ['nullable', 'string', 'max:64'],
        ];
    }

    /** @param Validator<mixed> $validator */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sectionKey = (string) $this->route('section');
            $definition = config('cms_structure.sections.'.$sectionKey);
            if (! is_array($definition)) {
                $validator->errors()->add('section', 'Unknown predefined section.');

                return;
            }

            $itemType = (string) $this->input('item_type');
            $expectedSource = (string) ($definition['source'] ?? '');
            $contentType = (string) ($definition['content'] ?? '');

            if ($contentType === 'albums') {
                $this->validateAlbumKey($validator, $sectionKey);
            }

            if ($contentType !== 'stories' && $this->filled('strategic_pillar_id')) {
                $validator->errors()->add('strategic_pillar_id', 'Only success stories can select a strategic goal.');
            }

            if ($contentType === 'links') {
                if ($itemType !== $expectedSource) {
                    $validator->errors()->add('item_type', 'This section accepts only '.$expectedSource.' records.');
                }
            } elseif ($contentType === 'announcements') {
                if (! in_array($itemType, ['inline', 'article'], true)) {
                    $validator->errors()->add('item_type', 'Ticker items must be inline announcements or published articles.');
                }

                if ($itemType === 'article' && $this->integer('item_id') <= 0) {
                    $validator->errors()->add('item_id', 'Select the article this announcement links to.');
                }
            } elseif ($itemType !== 'inline') {
                $validator->errors()->add('item_type', 'This section accepts inline content only.');
            }

            if ($itemType !== 'inline') {
                $this->validateSourceRecord($validator, $itemType, $this->integer('item_id'), $contentType);
            }

            $mediaId = $this->integer('media_id');
            if ($mediaId > 0 && ! Media::query()->images()->public()->whereKey($mediaId)->exists()) {
                $validator->errors()->add('media_id', 'Select a public image from the media library.');
            }

            $parentId = $this->integer('parent_item_id');
            if ($parentId > 0) {
                $section = HomepageSection::query()->where('key', $sectionKey)->first();
                $belongs = $section !== null && HomepageSectionItem::query()
                    ->whereKey($parentId)
                    ->where('homepage_section_id', $section->id)
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('parent_item_id', 'The parent image must belong to this section.');
                }
            }

            if (! $this->isSafeLink($this->input('url'))) {
                $validator->errors()->add('url', 'Links must be an internal path, an anchor, or an https:// URL.');
            }

            foreach ($this->input('translations', []) as $locale => $values) {
                if (! is_array($values) || ! $this->isSafeLink($values['url'] ?? null)) {
                    $validator->errors()->add("translations.{$locale}.url", 'Links must be an internal path, an anchor, or an https:// URL.');
                }
            }
        });
    }

    /** @param Validator<mixed> $validator */
    private function validateAlbumKey(Validator $validator, string $sectionKey): void
    {
        $key = trim((string) $this->input('item_key', ''));
        if ($key === '') {
            return;
        }

        if (preg_match('/^[A-Za-z0-9_-]+$/', $key) !== 1) {
            $validator->errors()->add('item_key', 'Use letters, numbers, hyphens and underscores for an album key.');

            return;
        }

        $section = HomepageSection::query()->where('key', $sectionKey)->first();
        if ($section === null) {
            return;
        }

        $current = $this->route('sectionItem');
        $currentId = is_object($current) && method_exists($current, 'getKey')
            ? (int) $current->getKey()
            : (int) $current;

        $query = HomepageSectionItem::query()
            ->where('homepage_section_id', $section->id)
            ->where('item_key', $key);

        if ($currentId > 0) {
            $query->whereKeyNot($currentId);
        }

        if ($query->exists()) {
            $validator->errors()->add('item_key', 'Another album already uses this key.');
        }
    }

    /** @param Validator<mixed> $validator */
    private function validateSourceRecord(
        Validator $validator,
        string $type,
        int $id,
        string $contentType = '',
    ): void {
        $model = match ($type) {
            'article' => Article::class,
            'project' => Project::class,
            'pillar' => StrategicPillar::class,
            'program' => Program::class,
            'partner' => DirectoryPartner::class,
            default => null,
        };

        $exists = $model !== null && $id > 0;

        if ($exists && $contentType === 'announcements' && $type === 'article') {
            $exists = Article::query()->published()->whereKey($id)->exists();
        } elseif ($exists) {
            /** @var class-string<Model> $model */
            $exists = $model::query()->whereKey($id)->exists();
        }

        if (! $exists) {
            $validator->errors()->add('item_id', $contentType === 'announcements' && $type === 'article'
                ? 'Select a published article.'
                : 'Select an existing content record.');
        }
    }

    private function isSafeLink(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (! is_string($value) || $value !== trim($value) || preg_match('/[\x00-\x1F\x7F\s]/', $value) === 1) {
            return false;
        }

        if (str_contains($value, '\\') || stripos($value, '%5c') !== false) {
            return false;
        }

        return preg_match('/^#[A-Za-z0-9_:-]+$/', $value) === 1
            || (str_starts_with($value, '/') && ! str_starts_with($value, '//'))
            || preg_match('/^https:\/\/[^\s]+$/i', $value) === 1;
    }
}
