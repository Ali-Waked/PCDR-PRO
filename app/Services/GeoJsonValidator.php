<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Validates and normalizes GeoJSON used by public and CMS map layers.
 *
 * The public surface only renders GeoJSON that passed this validator. The
 * validator intentionally keeps the stored shape intact while enforcing:
 * - supported GeoJSON object and geometry types,
 * - [longitude, latitude] coordinate ordering and world bounds,
 * - array-shaped feature properties,
 * - upload size and nesting limits.
 */
final class GeoJsonValidator
{
    public const MAX_BYTES = 2_000_000;

    public const MAX_COORDINATES = 20_000;

    public const MAX_DEPTH = 20;

    /** @var list<string> */
    private const OBJECT_TYPES = [
        'FeatureCollection', 'Feature', 'GeometryCollection',
    ];

    /** @var list<string> */
    private const GEOMETRY_TYPES = [
        'Point', 'MultiPoint', 'LineString', 'MultiLineString',
        'Polygon', 'MultiPolygon',
    ];

    public function normalize(string $geojson): string
    {
        $raw = trim($geojson);

        if ($raw === '') {
            throw $this->error(
                'GeoJSON cannot be empty.',
                'لا يمكن أن تكون بيانات GeoJSON فارغة.',
            );
        }

        if (strlen($raw) > self::MAX_BYTES) {
            throw $this->error(
                'GeoJSON is too large. Limit the file to 2 MB and simplify the geometry.',
                'ملف GeoJSON كبير جداً. الحد الأقصى 2 ميغابايت، ويُفضّل تبسيط الأشكال.',
            );
        }

        $decoded = json_decode($raw, true, 64, JSON_BIGINT_AS_STRING);

        if (! is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw $this->error(
                'Invalid GeoJSON. The value must be a valid JSON object.',
                'صيغة GeoJSON غير صالحة. يجب أن تكون البيانات كائن JSON صالحاً.',
            );
        }

        $this->assertObject($decoded, 0);

        $coordinates = [];
        $this->collectCoordinates($decoded, $coordinates, 0);

        if (count($coordinates) > self::MAX_COORDINATES) {
            throw $this->error(
                'GeoJSON contains too many coordinates. Simplify the layer before publishing.',
                'تحتوي بيانات GeoJSON على عدد كبير جداً من الإحداثيات. يرجى تبسيط الطبقة قبل النشر.',
            );
        }

        foreach ($coordinates as [$longitude, $latitude]) {
            if (! is_finite($longitude) || ! is_finite($latitude)
                || $longitude < -180 || $longitude > 180
                || $latitude < -90 || $latitude > 90) {
                throw $this->error(
                    'GeoJSON contains invalid coordinates. Use [longitude, latitude] within valid world bounds.',
                    'تحتوي بيانات GeoJSON على إحداثيات غير صالحة. استخدم [خط الطول، خط العرض] ضمن النطاق الجغرافي الصحيح.',
                );
            }
        }

        return json_encode(
            $decoded,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @param  array<mixed>  $node
     */
    private function assertObject(array $node, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw $this->error(
                'GeoJSON nesting is too deep.',
                'بنية GeoJSON متداخلة بشكل مفرط.',
            );
        }

        $type = $node['type'] ?? null;

        if (! is_string($type) || $type === '') {
            throw $this->error(
                'Invalid GeoJSON. The data must declare a supported GeoJSON type.',
                'صيغة GeoJSON غير صالحة. يجب أن تحتوي البيانات على نوع GeoJSON معتمد.',
            );
        }

        if (in_array($type, self::OBJECT_TYPES, true)) {
            $this->assertObjectType($node, $type, $depth);

            return;
        }

        if (! in_array($type, self::GEOMETRY_TYPES, true)) {
            throw $this->error(
                "Unsupported GeoJSON type [{$type}].",
                "نوع GeoJSON غير مدعوم [{$type}].",
            );
        }

        $this->assertGeometry($node, $depth);
    }

    /**
     * @param  array<mixed>  $node
     */
    private function assertObjectType(array $node, string $type, int $depth): void
    {
        if ($type === 'FeatureCollection') {
            $features = $node['features'] ?? null;

            if (! is_array($features) || ! array_is_list($features)) {
                throw $this->error(
                    'A FeatureCollection must contain a features array.',
                    'يجب أن يحتوي FeatureCollection على مصفوفة features.',
                );
            }

            foreach ($features as $feature) {
                if (! is_array($feature)) {
                    throw $this->error(
                        'Each feature must be a JSON object.',
                        'كل Feature يجب أن يكون كائن JSON.',
                    );
                }

                $this->assertObject($feature, $depth + 1);
            }

            return;
        }

        if ($type === 'Feature') {
            $featureType = $node['type'] ?? null;

            if ($featureType !== 'Feature') {
                throw $this->error(
                    'A FeatureCollection may only contain Feature objects.',
                    'لا يجوز أن يحتوي FeatureCollection إلا على كائنات Feature.',
                );
            }

            if (array_key_exists('properties', $node) && $node['properties'] !== null && ! is_array($node['properties'])) {
                throw $this->error(
                    'Feature properties must be a JSON object or null.',
                    'يجب أن تكون خصائص Feature كائن JSON أو null.',
                );
            }

            $geometry = $node['geometry'] ?? null;

            if ($geometry === null) {
                return;
            }

            if (! is_array($geometry)) {
                throw $this->error(
                    'Feature geometry must be a JSON object or null.',
                    'يجب أن تكون geometry داخل Feature كائن JSON أو null.',
                );
            }

            $this->assertObject($geometry, $depth + 1);

            return;
        }

        $geometries = $node['geometries'] ?? null;

        if (! is_array($geometries) || ! array_is_list($geometries)) {
            throw $this->error(
                'A GeometryCollection must contain a geometries array.',
                'يجب أن يحتوي GeometryCollection على مصفوفة geometries.',
            );
        }

        foreach ($geometries as $geometry) {
            if (! is_array($geometry)) {
                throw $this->error(
                    'Each geometry must be a JSON object.',
                    'كل geometry يجب أن يكون كائن JSON.',
                );
            }

            $this->assertObject($geometry, $depth + 1);
        }
    }

    /**
     * @param  array<mixed>  $node
     */
    private function assertGeometry(array $node, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw $this->error(
                'GeoJSON nesting is too deep.',
                'بنية GeoJSON متداخلة بشكل مفرط.',
            );
        }

        $coordinates = $node['coordinates'] ?? null;

        if (! is_array($coordinates)) {
            throw $this->error(
                'Geometry coordinates are missing or invalid.',
                'إحداثيات الشكل الهندسي مفقودة أو غير صالحة.',
            );
        }

        if ($coordinates === []) {
            return;
        }

        $this->assertCoordinateShape($coordinates, (string) $node['type'], $depth + 1);
    }

    /**
     * @param  array<mixed>  $value
     */
    private function assertCoordinateShape(array $value, string $type, int $depth): void
    {
        if ($depth > self::MAX_DEPTH + 4) {
            throw $this->error(
                'GeoJSON coordinates nesting is too deep.',
                'تداخل إحداثيات GeoJSON عميق بشكل مفرط.',
            );
        }

        if (array_is_list($value) && $this->isCoordinatePair($value)) {
            return;
        }

        foreach ($value as $child) {
            if (! is_array($child)) {
                throw $this->error(
                    'GeoJSON coordinates contain an invalid value.',
                    'تحتوي إحداثيات GeoJSON على قيمة غير صالحة.',
                );
            }

            $this->assertCoordinateShape($child, $type, $depth + 1);
        }
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isCoordinatePair(array $value): bool
    {
        return count($value) >= 2
            && array_key_exists(0, $value)
            && array_key_exists(1, $value)
            && is_numeric($value[0])
            && is_numeric($value[1]);
    }

    /**
     * @param  array<mixed>  $node
     * @param  list<array{0: float, 1: float}>  $coordinates
     */
    private function collectCoordinates(array $node, array &$coordinates, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw $this->error(
                'GeoJSON nesting is too deep.',
                'بنية GeoJSON متداخلة بشكل مفرط.',
            );
        }

        $type = $node['type'] ?? null;

        if ($type === 'FeatureCollection') {
            foreach ($node['features'] ?? [] as $feature) {
                $this->collectCoordinates($feature, $coordinates, $depth + 1);
            }

            return;
        }

        if ($type === 'Feature') {
            $geometry = $node['geometry'] ?? null;

            if (is_array($geometry)) {
                $this->collectCoordinates($geometry, $coordinates, $depth + 1);
            }

            return;
        }

        if ($type === 'GeometryCollection') {
            foreach ($node['geometries'] ?? [] as $geometry) {
                if (is_array($geometry)) {
                    $this->collectCoordinates($geometry, $coordinates, $depth + 1);
                }
            }

            return;
        }

        if (is_string($type) && in_array($type, self::GEOMETRY_TYPES, true)) {
            $this->collectCoordinatePairs($node['coordinates'] ?? [], $coordinates, $depth + 1);
        }
    }

    /**
     * @param  array<mixed>  $value
     * @param  list<array{0: float, 1: float}>  $coordinates
     */
    private function collectCoordinatePairs(array $value, array &$coordinates, int $depth): void
    {
        if ($depth > self::MAX_DEPTH + 4) {
            throw $this->error(
                'GeoJSON coordinates nesting is too deep.',
                'تداخل إحداثيات GeoJSON عميق بشكل مفرط.',
            );
        }

        if (array_is_list($value) && $this->isCoordinatePair($value)) {
            $coordinates[] = [(float) $value[0], (float) $value[1]];

            return;
        }

        foreach ($value as $child) {
            if (is_array($child)) {
                $this->collectCoordinatePairs($child, $coordinates, $depth + 1);
            }
        }
    }

    private function error(string $en, string $ar): ValidationException
    {
        return ValidationException::withMessages([
            'geojson' => app()->getLocale() === 'ar' ? $ar : $en,
        ]);
    }
}
