<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Menjalankan proses seeding data ke database.
     */
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Tanjung Priok Logistics Hub',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
            ],
            [
                'name' => 'Malahayati Cargo Terminal',
                'city' => 'Banda Aceh',
                'country' => 'Indonesia',
                'latitude' => 5.5483,
                'longitude' => 95.3238,
            ],
            [
                'name' => 'Tanjung Perak Port Hub',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'latitude' => -7.2575,
                'longitude' => 112.7521,
            ],
            [
                'name' => 'PSA Singapore Transshipment Gateway',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'latitude' => 1.3521,
                'longitude' => 103.8198,
            ],
            [
                'name' => 'Port Klang Freight Terminal',
                'city' => 'Kuala Lumpur',
                'country' => 'Malaysia',
                'latitude' => 3.1390,
                'longitude' => 101.6869,
            ],
            [
                'name' => 'Laem Chabang Logistics Port',
                'city' => 'Bangkok',
                'country' => 'Thailand',
                'latitude' => 13.7563,
                'longitude' => 100.5018,
            ],
            [
                'name' => 'Tokyo International Container Terminal',
                'city' => 'Tokyo',
                'country' => 'Japan',
                'latitude' => 35.6762,
                'longitude' => 139.6503,
            ],
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(
                ['city' => $loc['city'], 'country' => $loc['country']],
                $loc
            );
        }
    }
}

