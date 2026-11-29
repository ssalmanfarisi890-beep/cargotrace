<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace Delay Threshold Configuration
    |--------------------------------------------------------------------------
    |
    | Defines the thresholds in hours for categorizing shipment delay severity:
    | - NONE: delay_hours <= 0
    | - LOW: 0 < delay_hours <= low_max_hours (default: 6 hours)
    | - MEDIUM: low_max_hours < delay_hours <= medium_max_hours (default: 24 hours)
    | - HIGH: delay_hours > medium_max_hours
    |
    */
    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX', env('CARGOTRACE_LOW_THRESHOLD', 6)),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_MAX', env('CARGOTRACE_MEDIUM_THRESHOLD', 24)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Transit Buffer Hours
    |--------------------------------------------------------------------------
    |
    | When a tracking checkpoint occurs past the current ETA and no manual ETA
    | is supplied, the platform advances current ETA by this buffer duration.
    |
    */
    'default_transit_buffer_hours' => (int) env('CARGOTRACE_DEFAULT_TRANSIT_BUFFER_HOURS', 12),

    /*
    |--------------------------------------------------------------------------
    | Weather API Configuration (Open-Meteo)
    |--------------------------------------------------------------------------
    |
    | Configuration for querying weather conditions along transit lanes using
    | the Open-Meteo API. Responses are cached to prevent repeated API calls.
    |
    */
    'weather' => [
        'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('WEATHER_API_TIMEOUT', 5),
        'cache_minutes' => (int) env('WEATHER_CACHE_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Map Basemap Configuration
    |--------------------------------------------------------------------------
    |
    | OpenStreetMap is the primary default zero-dependency basemap.
    | CARTO Voyager is optionally supported when CARTO_BASEMAP_KEY is provided.
    |
    */
    'maps' => [
        'carto_key' => env('CARTO_BASEMAP_KEY', null),
    ],
];
