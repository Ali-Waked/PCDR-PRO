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
                    'ar' => 'ألصق GeoJSON معتمداً للنشر فقط (أو ارفع ملف .json/.geojson). لا تُدرج مواقع حساسة أو بيانات شخصية. يجب أن تكون الإحداثيات بصيغة [خط الطول، خط العرض].',
                    'en' => 'Paste GeoJSON approved for publication only (or upload a .json/.geojson file). Do not include sensitive locations or personal data. Coordinates must be [longitude, latitude].',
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
            $data['geojson'] = $this->normalizeGeoJson($geojson);
        }

        $this->assertMapSafetyReview($data);

        return $data;
    }

    /**
     * Validate, normalize, and size-limit GeoJSON before storage.
     */
    private function normalizeGeoJson(string $geojson): string
    {
        $raw = trim($geojson);
        $maxBytes = 2_000_000;

        if (strlen($raw) > $maxBytes) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('GeoJSON is too large. Limit the file to 2 MB and simplify the geometry.', 'ملف GeoJSON كبير جداً. الحد الأقصى 2 ميغابايت، ويُفضّل تبسيط الأشكال.'),
            ]);
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('Invalid GeoJSON. The value must be a valid JSON object.', 'صيغة GeoJSON غير صالحة. يجب أن تكون البيانات كائن JSON صالحاً.'),
            ]);
        }

        $allowed = [
            'FeatureCollection', 'Feature', 'GeometryCollection',
            'Point', 'MultiPoint', 'LineString', 'MultiLineString',
            'Polygon', 'MultiPolygon',
        ];

        $type = $decoded['type'] ?? null;
        if (! is_string($type) || ! in_array($type, $allowed, true)) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('Invalid GeoJSON. The data must declare a supported GeoJSON type.', 'صيغة GeoJSON غير صالحة. يجب أن تحتوي البيانات على نوع GeoJSON معتمد.'),
            ]);
        }

        $coords = [];
        $this->collectCoordinates($decoded, $coords, 0);

        if ($coords === []) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('GeoJSON must contain at least one valid coordinate pair.', 'يجب أن تحتوي بيانات GeoJSON على إحداثية واحدة صالحة على الأقل.'),
            ]);
        }

        if (count($coords) > 20000) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('GeoJSON contains too many coordinates. Simplify the layer before publishing.', 'تحتوي بيانات GeoJSON على عدد كبير جداً من الإحداثيات. يرجى تبسيط الطبقة قبل النشر.'),
            ]);
        }

        foreach ($coords as [$lng, $lat]) {
            if (! is_finite($lng) || ! is_finite($lat) || $lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError(
                        'GeoJSON contains invalid coordinates. Use [longitude, latitude] within valid world bounds.',
                        'تحتوي بيانات GeoJSON على إحداثيات غير صالحة. استخدم [خط الطول، خط العرض] ضمن النطاق الجغرافي الصحيح.',
                    ),
                ]);
            }
        }

        return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<mixed>  $node
     * @param  list<array{0:float,1:float}>  $coords
     */
    private function collectCoordinates(array $node, array &$coords, int $depth): void
    {
        if ($depth > 20) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('GeoJSON nesting is too deep.', 'بنية GeoJSON متداخلة بشكل مفرط.'),
            ]);
        }

        $type = $node['type'] ?? null;

        if ($type === 'FeatureCollection') {
            $features = $node['features'] ?? null;
            if (! is_array($features)) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError('A FeatureCollection must contain a features array.', 'يجب أن يحتوي FeatureCollection على مصفوفة features.'),
                ]);
            }
            foreach ($features as $feature) {
                if (! is_array($feature)) {
                    throw ValidationException::withMessages([
                        'geojson' => $this->geoJsonError('Each feature must be a JSON object.', 'كل Feature يجب أن يكون كائن JSON.'),
                    ]);
                }
                $this->collectCoordinates($feature, $coords, $depth + 1);
            }

            return;
        }

        if ($type === 'Feature') {
            $geometry = $node['geometry'] ?? null;
            if ($geometry === null) {
                return;
            }
            if (! is_array($geometry)) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError('Feature geometry must be a JSON object or null.', 'يجب أن تكون geometry داخل Feature كائن JSON أو null.'),
                ]);
            }
            $this->collectCoordinates($geometry, $coords, $depth + 1);

            return;
        }

        if ($type === 'GeometryCollection') {
            $geometries = $node['geometries'] ?? null;
            if (! is_array($geometries)) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError('A GeometryCollection must contain a geometries array.', 'يجب أن يحتوي GeometryCollection على مصفوفة geometries.'),
                ]);
            }
            foreach ($geometries as $geometry) {
                if (! is_array($geometry)) {
                    throw ValidationException::withMessages([
                        'geojson' => $this->geoJsonError('Each geometry must be a JSON object.', 'كل geometry يجب أن يكون كائن JSON.'),
                    ]);
                }
                $this->collectCoordinates($geometry, $coords, $depth + 1);
            }

            return;
        }

        if (is_string($type) && in_array($type, ['Point', 'MultiPoint', 'LineString', 'MultiLineString', 'Polygon', 'MultiPolygon'], true)) {
            if (! array_key_exists('coordinates', $node) || ! is_array($node['coordinates'])) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError('Geometry coordinates are missing or invalid.', 'إحداثيات الشكل الهندسي مفقودة أو غير صالحة.'),
                ]);
            }
            $this->collectCoordinatePairs($node['coordinates'], $coords, $depth + 1);
        }
    }

    /**
     * @param  array<mixed>  $value
     * @param  list<array{0:float,1:float}>  $coords
     */
    private function collectCoordinatePairs(array $value, array &$coords, int $depth): void
    {
        if ($depth > 20) {
            throw ValidationException::withMessages([
                'geojson' => $this->geoJsonError('GeoJSON coordinates nesting is too deep.', 'تداخل إحداثيات GeoJSON عميق بشكل مفرط.'),
            ]);
        }

        if (array_is_list($value) && count($value) >= 2 && is_numeric($value[0]) && is_numeric($value[1])) {
            $coords[] = [(float) $value[0], (float) $value[1]];

            return;
        }

        foreach ($value as $child) {
            if (! is_array($child)) {
                throw ValidationException::withMessages([
                    'geojson' => $this->geoJsonError('GeoJSON coordinates contain an invalid value.', 'تحتوي إحداثيات GeoJSON على قيمة غير صالحة.'),
                ]);
            }
            $this->collectCoordinatePairs($child, $coords, $depth + 1);
        }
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
