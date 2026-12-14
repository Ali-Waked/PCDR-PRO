<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\Map;
use App\Models\MapAttachment;
use App\Models\Media;
use App\Services\MapsService;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class MapController extends ManagedContentController
{
    protected string $modelClass = Map::class;

    protected string $permissionPrefix = 'map_layers';

    protected string $routeName = 'cms.maps';

    protected string $path = 'cms/maps';

    protected string $viewDirectory = 'Cms/Maps';

    protected array $title = ['ar' => 'الخرائط', 'en' => 'Maps'];

    protected string $publicSlugPath = 'maps';

    protected function fields(): array
    {
        return [
            [
                'key' => 'map_type',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'نوع الخريطة', 'en' => 'Map type'],
                'options' => $this->optionsFromLabels(Map::types()),
                'default' => Map::TYPE_INTERVENTION_AREAS,
            ],
            [
                'key' => 'publication_mode',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'طريقة العرض', 'en' => 'Publication mode'],
                'options' => $this->optionsFromLabels(Map::publicationModes()),
                'default' => Map::MODE_INTERACTIVE,
            ],
            $this->statusField(),
            [
                'key' => 'verification_status',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'حالة التحقق', 'en' => 'Verification status'],
                'options' => $this->optionsFromLabels(Map::verificationStatuses()),
                'default' => Map::VERIFICATION_UNVERIFIED,
            ],
            [
                'key' => 'source_name',
                'type' => 'text',
                'label' => ['ar' => 'اسم المصدر', 'en' => 'Source name'],
            ],
            [
                'key' => 'source_url',
                'type' => 'url',
                'label' => ['ar' => 'رابط المصدر', 'en' => 'Source URL'],
            ],
            [
                'key' => 'collection_date',
                'type' => 'date',
                'label' => ['ar' => 'تاريخ جمع البيانات', 'en' => 'Data collection date'],
            ],
            [
                'key' => 'last_updated_date',
                'type' => 'date',
                'label' => ['ar' => 'تاريخ آخر تحديث', 'en' => 'Last updated date'],
            ],
            $this->displayOrderField(),
            [
                'key' => 'static_media_id',
                'type' => 'select',
                'label' => ['ar' => 'الخريطة الثابتة (صورة أو PDF)', 'en' => 'Static map (image or PDF)'],
                'options' => $this->staticMediaOptions(),
                'help' => [
                    'ar' => 'ارفع الملف أولاً من المكتبة الإعلامية ثم اختره هنا. مطلوب لوضع الخريطة الثابتة.',
                    'en' => 'Upload the file in the Media Library first, then select it here. Required for static maps.',
                ],
            ],
            [
                'key' => 'is_demo',
                'type' => 'checkbox',
                'label' => ['ar' => 'بيانات تجريبية', 'en' => 'Demo data'],
                'help' => [
                    'ar' => 'عند التفعيل تظهر لافتة واضحة بأن البيانات تجريبية وليست ميدانية.',
                    'en' => 'When enabled, a clear banner states that the data is demo, not field data.',
                ],
            ],
            [
                'key' => 'safety_reviewed',
                'type' => 'checkbox',
                'label' => ['ar' => 'تمت مراجعة السلامة والخصوصية', 'en' => 'Safety & privacy reviewed'],
                'help' => [
                    'ar' => 'إلزامي قبل النشر العام: تأكد أن الخريطة لا تكشف مواقع حساسة أو بيانات شخصية.',
                    'en' => 'Required before public publication: confirm the map exposes no sensitive locations or personal data.',
                ],
            ],
            $this->publicField('خريطة عامة معتمدة', 'Approved public map'),
        ];
    }

    protected function translationFields(): array
    {
        return [
            [
                'key' => 'title',
                'type' => 'text',
                'required' => ['ar'],
                'label' => ['ar' => 'عنوان الخريطة', 'en' => 'Map title'],
            ],
            [
                'key' => 'slug',
                'type' => 'text',
                'label' => ['ar' => 'الرابط اللطيف', 'en' => 'Slug'],
                'max' => 180,
            ],
            [
                'key' => 'description',
                'type' => 'textarea',
                'label' => ['ar' => 'وصف الخريطة', 'en' => 'Map description'],
            ],
            [
                'key' => 'caption',
                'type' => 'textarea',
                'label' => ['ar' => 'تعليق مختصر', 'en' => 'Short caption'],
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function formOptions(): array
    {
        return [
            'mapTypes' => $this->optionsFromLabels(Map::types()),
            'publicationModes' => $this->optionsFromLabels(Map::publicationModes()),
            'verificationStatuses' => $this->optionsFromLabels(Map::verificationStatuses()),
            'mediaPickerUrl' => route('cms.media.picker', ['locale' => app()->getLocale()]),
            'attachmentKinds' => [
                ['value' => MapAttachment::KIND_IMAGE, 'label' => ['ar' => 'صورة', 'en' => 'Image']],
                ['value' => MapAttachment::KIND_PDF, 'label' => ['ar' => 'ملف PDF', 'en' => 'PDF']],
                ['value' => MapAttachment::KIND_DOCUMENT, 'label' => ['ar' => 'مستند', 'en' => 'Document']],
            ],
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function applyIndexFilters(Builder $query, Request $request): Builder
    {
        $type = (string) $request->query('type', 'all');
        if ($type !== 'all' && in_array($type, Map::typeValues(), true)) {
            $query->where('map_type', $type);
        }

        $mode = (string) $request->query('mode', 'all');
        if ($mode !== 'all' && array_key_exists($mode, Map::publicationModes())) {
            $query->where('publication_mode', $mode);
        }

        $verification = (string) $request->query('verification', 'all');
        if ($verification !== 'all' && array_key_exists($verification, Map::verificationStatuses())) {
            $query->where('verification_status', $verification);
        }

        $visibility = (string) $request->query('visibility', 'all');
        if ($visibility === 'public') {
            $query->where('is_public', true);
        } elseif ($visibility === 'private') {
            $query->where('is_public', false);
        }

        return $query;
    }

    /**
     * @return array<string,mixed>
     */
    protected function indexFilters(Request $request): array
    {
        $mode = (string) $request->query('mode', 'all');
        $verification = (string) $request->query('verification', 'all');
        $visibility = (string) $request->query('visibility', 'all');
        $type = (string) $request->query('type', 'all');

        return [
            'type' => array_key_exists($type, Map::types()) ? $type : 'all',
            'mode' => array_key_exists($mode, Map::publicationModes()) ? $mode : 'all',
            'verification' => array_key_exists($verification, Map::verificationStatuses()) ? $verification : 'all',
            'visibility' => in_array($visibility, ['all', 'public', 'private'], true) ? $visibility : 'all',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function indexProps(Request $request): array
    {
        return [
            'mapTypes' => $this->optionsFromLabels(Map::types()),
            'publicationModes' => $this->optionsFromLabels(Map::publicationModes()),
            'verificationStatuses' => $this->optionsFromLabels(Map::verificationStatuses()),
        ];
    }

    /**
     * @return list<array{key:string,label:array{ar:string,en:string}}>
     */
    protected function columns(): array
    {
        return [
            ['key' => 'title', 'label' => ['ar' => 'الخريطة', 'en' => 'Map']],
            ['key' => 'statusLabel', 'label' => ['ar' => 'الحالة', 'en' => 'Status']],
            ['key' => 'mapTypeLabel', 'label' => ['ar' => 'النوع', 'en' => 'Type']],
            ['key' => 'modeLabel', 'label' => ['ar' => 'طريقة العرض', 'en' => 'Mode']],
            ['key' => 'verificationLabel', 'label' => ['ar' => 'التحقق', 'en' => 'Verification']],
            ['key' => 'visibility', 'label' => ['ar' => 'الظهور', 'en' => 'Visibility']],
            ['key' => 'layerCount', 'label' => ['ar' => 'الطبقات', 'en' => 'Layers']],
            ['key' => 'updatedAt', 'label' => ['ar' => 'آخر تحديث', 'en' => 'Updated']],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function listRow(Model $record, string $locale): array
    {
        $row = parent::listRow($record, $locale);

        if (! $record instanceof Map) {
            return $row;
        }

        return [
            ...$row,
            'mapType' => (string) $record->map_type,
            'mapTypeLabel' => $record->typeLabel($locale),
            'mode' => (string) $record->publication_mode,
            'modeLabel' => $record->modeLabel($locale),
            'verification' => (string) $record->verification_status,
            'verificationLabel' => $record->verificationLabel($locale),
            'isDemo' => (bool) $record->is_demo || $record->verification_status === Map::VERIFICATION_DEMO,
            'isPublic' => (bool) $record->is_public,
            'safetyReviewed' => (bool) $record->safety_reviewed,
            'layerCount' => (int) $record->layers()->count(),
            'attachmentCount' => (int) $record->attachments()->count(),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function recordPayload(Model $record, string $locale): array
    {
        $payload = parent::recordPayload($record, $locale);

        if (! $record instanceof Map) {
            return $payload;
        }

        $record->loadMissing(['attachments.media.translations', 'layers']);

        $payload['attachments'] = $record->exists
            ? $record->attachments
                ->map(fn (MapAttachment $attachment): array => [
                    'id' => (int) $attachment->id,
                    'media_id' => (int) $attachment->media_id,
                    'kind' => (string) $attachment->kind,
                    'display_order' => (int) $attachment->display_order,
                    'name' => (string) ($attachment->media?->original_name ?? '#'.$attachment->media_id),
                    'url' => $attachment->media instanceof Media
                        ? MediaUrl::for($attachment->media, $locale)
                        : null,
                ])
                ->values()
                ->all()
            : [];
        $payload['layerCount'] = $record->exists ? $record->layers->count() : 0;
        $payload['exists'] = $record->exists;

        return $payload;
    }

    /**
     * @return array<string,mixed>
     */
    protected function extraRules(Request $request, ?Model $record): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:40'],
            'attachments.*.media_id' => ['required', 'integer', 'exists:media,id'],
            'attachments.*.kind' => ['required', Rule::in([
                MapAttachment::KIND_IMAGE,
                MapAttachment::KIND_PDF,
                MapAttachment::KIND_DOCUMENT,
            ])],
            'attachments.*.display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @param  array<string,mixed>  $data
     */
    protected function afterSave(Model $record, array $data, Request $request): void
    {
        if (! $record instanceof Map || ! array_key_exists('attachments', $data)) {
            return;
        }

        $record->attachments()->delete();

        foreach (array_values((array) ($data['attachments'] ?? [])) as $index => $attachment) {
            if (! is_array($attachment)) {
                continue;
            }

            $mediaId = (int) ($attachment['media_id'] ?? 0);
            if ($mediaId <= 0) {
                continue;
            }

            $record->attachments()->create([
                'media_id' => $mediaId,
                'kind' => (string) ($attachment['kind'] ?? MapAttachment::KIND_IMAGE),
                'display_order' => (int) ($attachment['display_order'] ?? $index),
            ]);
        }
    }

    public function preview(string $locale, string $record, MapsService $maps): Response
    {
        $this->authorizeCms($this->permissionPrefix.'.view');

        /** @var Map $map */
        $map = $this->resolveRecord($record);

        return Inertia::render('Public/Maps/Show', [
            'map' => $maps->preview($map, $locale),
            'provider' => config('maps'),
            'mapTypes' => collect(Map::types())
                ->map(fn (array $labels, string $key): array => [
                    'key' => $key,
                    'label' => $labels[$locale] ?? $labels['en'],
                ])
                ->values()
                ->all(),
            'preview' => true,
            'meta' => [
                'title' => $map->translate($locale)?->title ?: $map->translate('ar')?->title,
                'description' => $map->translate($locale)?->description,
                'robots' => 'noindex,nofollow',
            ],
        ]);
    }

    protected function assertCanPublish(Model $record, string $target): void
    {
        parent::assertCanPublish($record, $target);

        if ($target !== 'published' || ! (bool) $record->getAttribute('is_public')) {
            return;
        }

        if (! (bool) $record->getAttribute('safety_reviewed')) {
            throw ValidationException::withMessages([
                'status' => $this->localized(
                    'Cannot publish publicly until safety and privacy review is completed.',
                    'لا يمكن النشر العام قبل إكمال مراجعة السلامة والخصوصية.',
                ),
            ]);
        }

        if ((string) $record->getAttribute('publication_mode') === Map::MODE_STATIC
            && $record->getAttribute('static_media_id') === null) {
            throw ValidationException::withMessages([
                'status' => $this->localized(
                    'A static map must have an uploaded image or PDF before publication.',
                    'يجب رفع صورة أو ملف PDF للخريطة الثابتة قبل النشر.',
                ),
            ]);
        }
    }

    /**
     * @param  array<string, array{ar: string, en: string}>  $labels
     * @return list<array{value: string, label: array{ar: string, en: string}}>
     */
    private function optionsFromLabels(array $labels): array
    {
        return collect($labels)
            ->map(fn (array $label, string $value): array => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** @return list<array{value: string, label: array{ar: string, en: string}}> */
    private function staticMediaOptions(): array
    {
        return Media::query()
            ->where('is_restricted', false)
            ->whereIn('type', ['image', 'document'])
            ->with('translations')
            ->orderBy('original_name')
            ->limit(200)
            ->get()
            ->map(fn (Media $media): array => [
                'value' => (string) $media->id,
                'label' => [
                    'ar' => $media->original_name,
                    'en' => $media->original_name,
                ],
            ])
            ->values()
            ->all();
    }

    private function localized(string $en, string $ar): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
