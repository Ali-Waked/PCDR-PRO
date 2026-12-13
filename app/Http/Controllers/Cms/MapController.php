<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\Map;
use App\Models\Media;
use App\Services\MapsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class MapController extends ManagedContentController
{
    protected string $modelClass = Map::class;

    protected string $permissionPrefix = 'map_layers';

    protected string $routeName = 'cms.maps';

    protected string $path = 'cms/maps';

    protected string $viewDirectory = 'Cms/Managed';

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
