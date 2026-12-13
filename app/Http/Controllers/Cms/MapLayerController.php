<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\Map;
use App\Models\MapLayer;
use App\Services\GeoJsonValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class MapLayerController extends ManagedContentController
{
    protected string $modelClass = MapLayer::class;

    protected string $permissionPrefix = 'map_layers';

    protected string $routeName = 'cms.map-layers';

    protected string $path = 'cms/map-layers';

    protected string $viewDirectory = 'Cms/Managed';

    protected array $title = ['ar' => 'طبقات الخرائط', 'en' => 'Map Layers'];

    protected function fields(): array
    {
        $mapOptions = Map::query()
            ->with('translations')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Map $map): array => [
                'value' => (string) $map->id,
                'label' => [
                    'ar' => $map->translate('ar')?->title ?: '#'.$map->id,
                    'en' => $map->translate('en')?->title ?: ($map->translate('ar')?->title ?: '#'.$map->id),
                ],
            ])
            ->values()
            ->all();

        return [
            [
                'key' => 'map_id',
                'type' => 'select',
                'label' => ['ar' => 'الخريطة التابعة', 'en' => 'Parent map'],
                'options' => $mapOptions,
                'help' => [
                    'ar' => 'اختر الخريطة التي ستظهر هذه الطبقة ضمنها. الطبقات غير المرتبطة تظهر في مركز المعلومات فقط.',
                    'en' => 'Choose the map this layer belongs to. Unassigned layers only appear in the Information Center.',
                ],
            ],
            [
                'key' => 'layer_type',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'نوع الطبقة', 'en' => 'Layer type'],
                'options' => [
                    ['value' => 'points', 'label' => ['ar' => 'نقاط', 'en' => 'Points']],
                    ['value' => 'lines', 'label' => ['ar' => 'خطوط', 'en' => 'Lines']],
                    ['value' => 'polygons', 'label' => ['ar' => 'مضلعات', 'en' => 'Polygons']],
                ],
                'default' => 'points',
            ],
            $this->statusField(),
            [
                'key' => 'geojson',
                'type' => 'json',
                'label' => ['ar' => 'بيانات GeoJSON', 'en' => 'GeoJSON data'],
                'help' => [
                    'ar' => 'ألصق GeoJSON معتمداً للنشر فقط (أو ارفع ملف .json/.geojson). لا تُدرج مواقع حساسة أو بيانات شخصية. يجب أن تكون الإحداثيات بصيغة [خط الطول، خط العرض].',
                    'en' => 'Paste GeoJSON approved for publication only (or upload a .json/.geojson file). Do not include sensitive locations or personal data. Coordinates must be [longitude, latitude].',
                ],
            ],
            [
                'key' => 'legend',
                'type' => 'json',
                'label' => ['ar' => 'مفتاح الخريطة (JSON)', 'en' => 'Legend (JSON)'],
                'help' => [
                    'ar' => 'اختياري: مصفوفة عناصر مثل [{"label":{"ar":"منطقة","en":"Area"},"color":"#3E5172"}].',
                    'en' => 'Optional: an array such as [{"label":{"ar":"منطقة","en":"Area"},"color":"#3E5172"}].',
                ],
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
                'key' => 'as_of_date',
                'type' => 'date',
                'label' => ['ar' => 'تاريخ البيانات', 'en' => 'As-of date'],
            ],
            $this->displayOrderField(),
            [
                'key' => 'style_color',
                'type' => 'text',
                'label' => ['ar' => 'لون الطبقة (اختياري)', 'en' => 'Layer color (optional)'],
                'max' => 20,
                'help' => [
                    'ar' => 'قيمة hex مثل #237E7A. تُستخدم لتمييز الطبقة على الخريطة.',
                    'en' => 'A hex value such as #237E7A. Used to distinguish the layer on the map.',
                ],
            ],
            [
                'key' => 'style_opacity',
                'type' => 'number',
                'label' => ['ar' => 'شفافية التعبئة % (اختياري)', 'en' => 'Fill opacity % (optional)'],
                'max' => 100,
                'help' => [
                    'ar' => 'من 0 إلى 100. اتركها فارغة للقيمة الافتراضية.',
                    'en' => '0 to 100. Leave empty for the default.',
                ],
            ],
            [
                'key' => 'safety_reviewed',
                'type' => 'checkbox',
                'label' => ['ar' => 'تمت مراجعة السلامة والخصوصية', 'en' => 'Safety & privacy reviewed'],
                'help' => [
                    'ar' => 'إلزامي قبل النشر العام: تأكد أن الطبقة لا تكشف مواقع حساسة أو بيانات شخصية وأن المصدر معتمد.',
                    'en' => 'Required before public publication: confirm the layer exposes no sensitive locations or personal data and the source is approved.',
                ],
            ],
            $this->publicField('طبقة عامة معتمدة', 'Approved public layer'),
        ];
    }

    protected function translationFields(): array
    {
        return [
            [
                'key' => 'title',
                'type' => 'text',
                'required' => ['ar'],
                'label' => ['ar' => 'عنوان الطبقة', 'en' => 'Layer title'],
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
                'label' => ['ar' => 'الوصف', 'en' => 'Description'],
            ],
        ];
    }

    protected function afterValidation(Request $request, array $data, ?Model $record): array
    {
        $color = trim((string) ($data['style_color'] ?? ''));
        if ($color === '') {
            $data['style_color'] = null;
        } elseif (! preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
            throw ValidationException::withMessages([
                'style_color' => app()->getLocale() === 'ar'
                    ? 'لون الطبقة يجب أن يكون بصيغة hex مثل #237E7A.'
                    : 'Layer color must be a hex value such as #237E7A.',
            ]);
        } else {
            $data['style_color'] = strtoupper($color);
        }

        if (($data['style_opacity'] ?? null) !== null && $data['style_opacity'] !== '') {
            $opacity = (int) $data['style_opacity'];
            if ($opacity < 0 || $opacity > 100) {
                throw ValidationException::withMessages([
                    'style_opacity' => app()->getLocale() === 'ar'
                        ? 'قيمة الشفافية يجب أن تكون بين 0 و 100.'
                        : 'Opacity must be between 0 and 100.',
                ]);
            }
            $data['style_opacity'] = $opacity;
        } else {
            $data['style_opacity'] = null;
        }

        $geojson = $data['geojson'] ?? null;

        if (! is_string($geojson) || trim($geojson) === '') {
            $data['geojson'] = null;
        } else {
            $data['geojson'] = app(GeoJsonValidator::class)->normalize($geojson);
        }

        $legend = $data['legend'] ?? null;

        if (! is_string($legend) || trim($legend) === '') {
            $data['legend'] = null;
        } else {
            $data['legend'] = $this->normalizeLegend($legend);
        }

        $this->assertMapSafetyReview($data);

        return $data;
    }

    private function normalizeLegend(string $legend): string
    {
        $decoded = json_decode(trim($legend), true);

        if (! is_array($decoded) || ! array_is_list($decoded) || count($decoded) > 20) {
            throw ValidationException::withMessages([
                'legend' => $this->geoJsonError(
                    'Legend must be a JSON array with at most 20 items.',
                    'يجب أن يكون مفتاح الخريطة مصفوفة JSON لا تزيد عن 20 عنصراً.',
                ),
            ]);
        }

        foreach ($decoded as $item) {
            if (! is_array($item) || ! isset($item['label']) || ! is_array($item['label'])) {
                throw ValidationException::withMessages([
                    'legend' => $this->geoJsonError(
                        'Each legend item must include a bilingual label object.',
                        'يجب أن يتضمن كل عنصر في مفتاح الخريطة كائن تسمية ثنائي اللغة.',
                    ),
                ]);
            }

            $color = (string) ($item['color'] ?? '');

            if ($color !== '' && ! preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
                throw ValidationException::withMessages([
                    'legend' => $this->geoJsonError(
                        'Legend colors must be hex values such as #3E5172.',
                        'يجب أن تكون ألوان مفتاح الخريطة بصيغة hex مثل #3E5172.',
                    ),
                ]);
            }
        }

        return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function assertMapSafetyReview(array $data): void
    {
        $status = (string) ($data['status'] ?? 'draft');
        $isPublic = (bool) ($data['is_public'] ?? false);
        $safetyReviewed = (bool) ($data['safety_reviewed'] ?? false);

        if ($status === 'published' && $isPublic && ! $safetyReviewed) {
            throw ValidationException::withMessages([
                'safety_reviewed' => $this->geoJsonError(
                    'Safety and privacy review is required before publishing a public map layer.',
                    'مراجعة السلامة والخصوصية إلزامية قبل نشر طبقة خريطة عامة.',
                ),
            ]);
        }
    }

    private function geoJsonError(string $en, string $ar): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }

    protected function assertCanPublish(Model $record, string $target): void
    {
        parent::assertCanPublish($record, $target);

        if ($target !== 'published' || ! (bool) $record->getAttribute('is_public')) {
            return;
        }

        if (! (bool) $record->getAttribute('safety_reviewed')) {
            throw ValidationException::withMessages([
                'status' => $this->geoJsonError(
                    'Cannot publish publicly until safety and privacy review is completed.',
                    'لا يمكن النشر العام قبل إكمال مراجعة السلامة والخصوصية.',
                ),
            ]);
        }
    }
}
