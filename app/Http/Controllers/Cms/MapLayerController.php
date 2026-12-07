<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\MapLayer;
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
        return [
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
                    'ar' => 'ألصق GeoJSON معتمداً للنشر فقط. لا تُدرج مواقع حساسة أو بيانات شخصية.',
                    'en' => 'Paste GeoJSON approved for publication only. Do not include sensitive locations or personal data.',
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
        $geojson = $data['geojson'] ?? null;

        if (! is_string($geojson) || trim($geojson) === '') {
            $data['geojson'] = null;

            return $data;
        }

        $decoded = json_decode($geojson, true);

        $allowed = [
            'FeatureCollection', 'Feature', 'GeometryCollection',
            'Point', 'MultiPoint', 'LineString', 'MultiLineString',
            'Polygon', 'MultiPolygon',
        ];

        if (! is_array($decoded) || ! in_array($decoded['type'] ?? null, $allowed, true)) {
            throw ValidationException::withMessages([
                'geojson' => app()->getLocale() === 'ar'
                    ? 'صيغة GeoJSON غير صالحة. يجب أن تحتوي البيانات على نوع هندسي معتمد.'
                    : 'Invalid GeoJSON. The data must declare a supported geometry type.',
            ]);
        }

        $data['geojson'] = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $data;
    }
}
