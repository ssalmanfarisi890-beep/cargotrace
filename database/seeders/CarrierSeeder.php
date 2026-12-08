<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Menjalankan proses seeding data ke database.
     */
    public function run(): void
    {
        $carriers = [
            [
                'name' => 'CargoTrace Express',
                'code' => 'CTE',
                'type' => 'Express Air Freight',
                'description' => 'Specialized in high-priority domestic and international express air cargo services.',
                'is_active' => true,
            ],
            [
                'name' => 'Nusantara Global Logistics',
                'code' => 'NGL',
                'type' => 'Multimodal & Ocean Shipping',
                'description' => 'Comprehensive archipelago freight forwarding and intermodal sea transport.',
                'is_active' => true,
            ],
            [
                'name' => 'Pacific Freight',
                'code' => 'PCF',
                'type' => 'International Ocean Carrier',
                'description' => 'Deep-sea container carrier operating across Asia-Pacific major maritime routes.',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                ['code' => $carrier['code']],
                $carrier
            );
        }
    }
}

