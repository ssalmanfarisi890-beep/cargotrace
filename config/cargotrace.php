<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Ambang Batas Keterlambatan CargoTrace
    |--------------------------------------------------------------------------
    |
    | Mendefinisikan ambang batas dalam jam untuk menentukan tingkat keparahan keterlambatan:
    | - NONE: delay_hours <= 0 (Tepat Waktu)
    | - LOW: 0 < delay_hours <= low_max_hours (Keterlambatan Ringan, bawaan: 6 jam)
    | - MEDIUM: low_max_hours < delay_hours <= medium_max_hours (Keterlambatan Sedang, bawaan: 24 jam)
    | - HIGH: delay_hours > medium_max_hours (Keterlambatan Tinggi)
    |
    */
    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX', env('CARGOTRACE_LOW_THRESHOLD', 6)),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_MAX', env('CARGOTRACE_MEDIUM_THRESHOLD', 24)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Durasi Tambahan Transit Bawaan (Default Transit Buffer Hours)
    |--------------------------------------------------------------------------
    |
    | Ketika checkpoint pelacakan tercatat melewati ETA saat ini dan tidak ada
    | input ETA manual baru, sistem memajukan ETA dengan durasi buffer ini.
    |
    */
    'default_transit_buffer_hours' => (int) env('CARGOTRACE_DEFAULT_TRANSIT_BUFFER_HOURS', 12),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi API Cuaca (Open-Meteo)
    |--------------------------------------------------------------------------
    |
    | Konfigurasi pemantauan kondisi cuaca di rute transit menggunakan API Open-Meteo.
    | Respons disimpan dalam cache untuk mencegah pemanggilan API berulang.
    |
    */
    'weather' => [
        'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('WEATHER_API_TIMEOUT', 5),
        'cache_minutes' => (int) env('WEATHER_CACHE_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Lapisan Peta Dasar (Basemap)
    |--------------------------------------------------------------------------
    |
    | OpenStreetMap adalah peta dasar utama bawaan tanpa dependensi API key.
    | CARTO Voyager didukung opsional jika CARTO_BASEMAP_KEY disediakan.
    |
    */
    'maps' => [
        'carto_key' => env('CARTO_BASEMAP_KEY', null),
    ],
];
