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
        'low_max_hours' => (int) env('CARGOTRACE_LOW_THRESHOLD', 6),
        'medium_max_hours' => (int) env('CARGOTRACE_MEDIUM_THRESHOLD', 24),
    ],
];

