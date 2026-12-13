<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Public map provider
|--------------------------------------------------------------------------
|
| The public map experience uses Leaflet with an OpenStreetMap-compatible
| raster tile provider. No Google Maps API key or billing account is needed.
| Operators can point MAPS_TILE_URL at any compliant provider (for example a
| self-hosted OSM tile server) and update the attribution text accordingly.
|
*/

return [
    'tiles' => [
        'url' => (string) env('MAPS_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => (string) env('MAPS_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a> contributors'),
        'subdomains' => (string) env('MAPS_TILE_SUBDOMAINS', 'abc'),
        'max_zoom' => (int) env('MAPS_TILE_MAX_ZOOM', 19),
    ],
    'defaults' => [
        // Central Gaza Strip; demo data stays around this area.
        'center' => [
            'lat' => (float) env('MAPS_DEFAULT_LAT', 31.5017),
            'lng' => (float) env('MAPS_DEFAULT_LNG', 34.4668),
        ],
        'zoom' => (int) env('MAPS_DEFAULT_ZOOM', 9),
        'min_zoom' => (int) env('MAPS_MIN_ZOOM', 3),
    ],
];
