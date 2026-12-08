<?php

namespace Database\Seeders;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    /**
     * Menjalankan proses seeding data ke database.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $customer2 = User::where('email', 'customer2@globaltech.com')->firstOrFail();

        $carrierCTE = Carrier::where('code', 'CTE')->firstOrFail();
        $carrierNGL = Carrier::where('code', 'NGL')->firstOrFail();
        $carrierPCF = Carrier::where('code', 'PCF')->firstOrFail();

        $locJakarta = Location::where('city', 'Jakarta')->firstOrFail();
        $locAceh = Location::where('city', 'Banda Aceh')->firstOrFail();
        $locSurabaya = Location::where('city', 'Surabaya')->firstOrFail();
        $locSingapore = Location::where('city', 'Singapore')->firstOrFail();
        $locKL = Location::where('city', 'Kuala Lumpur')->firstOrFail();
        $locBangkok = Location::where('city', 'Bangkok')->firstOrFail();
        $locTokyo = Location::where('city', 'Tokyo')->firstOrFail();

        // -------------------------------------------------------------
        // Pengiriman 1: CT-2026-001 (Pelanggan 1 | Jakarta -> Singapura | Terkirim, Tepat Waktu)
        // -------------------------------------------------------------
        $expDep1 = Carbon::parse('2026-11-01 08:00:00');
        $expArr1 = Carbon::parse('2026-11-03 16:00:00');
        $eta1 = Carbon::parse('2026-11-03 15:30:00');

        $shipment1 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-001'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carrierCTE->id,
                'origin_location_id' => $locJakarta->id,
                'destination_location_id' => $locSingapore->id,
                'cargo_category' => 'Consumer Electronics',
                'total_weight' => 750.00,
                'expected_departure' => $expDep1,
                'expected_arrival' => $expArr1,
                'current_eta' => $eta1,
                'current_status' => ShipmentStatus::DELIVERED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => DelaySeverity::NONE,
            ]
        );

        $shipment1->items()->delete();
        $shipment1->items()->createMany([
            [
                'item_name' => 'UltraBook Pro 14" OLED',
                'cargo_category' => 'Consumer Electronics',
                'quantity' => 250,
                'weight' => 450.00,
            ],
            [
                'item_name' => 'High-Speed USB-C Thunderbolt Docks',
                'cargo_category' => 'Accessories',
                'quantity' => 1200,
                'weight' => 300.00,
            ],
        ]);

        $shipment1->trackingEvents()->delete();
        $shipment1->trackingEvents()->createMany([
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Jakarta Operations Hub',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Shipment booking registered and barcode label printed.',
                'event_timestamp' => Carbon::parse('2026-11-01 08:30:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Soekarno-Hatta Air Cargo Terminal',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Air cargo space booked on CTE Flight 602.',
                'event_timestamp' => Carbon::parse('2026-11-01 11:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::PICKED_UP,
                'location_name' => 'Jakarta Air Freight Berth',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Cargo unit load device (ULD) accepted by ground handling.',
                'event_timestamp' => Carbon::parse('2026-11-01 15:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locSingapore->id,
                'status' => ShipmentStatus::IN_TRANSIT,
                'location_name' => 'Changi Freight Gateway',
                'latitude' => $locSingapore->latitude,
                'longitude' => $locSingapore->longitude,
                'description' => 'Aircraft landed safely; customs declaration cleared at inbound hub.',
                'event_timestamp' => Carbon::parse('2026-11-02 10:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locSingapore->id,
                'status' => ShipmentStatus::DELIVERED,
                'location_name' => 'PSA Singapore Transshipment Gateway',
                'latitude' => $locSingapore->latitude,
                'longitude' => $locSingapore->longitude,
                'description' => 'Consignment successfully delivered to recipient consignee warehouse.',
                'event_timestamp' => Carbon::parse('2026-11-03 15:30:00'),
                'created_by' => $operator->id,
            ],
        ]);

        Notification::updateOrCreate(
            ['shipment_id' => $shipment1->id, 'title' => 'Shipment Delivered: CT-2026-001'],
            [
                'user_id' => $customer1->id,
                'message' => 'Your shipment CT-2026-001 has been safely delivered to Singapore on 2026-11-03 15:30.',
                'is_read' => true,
            ]
        );

        AuditLog::record(
            'DELIVER_SHIPMENT',
            $shipment1,
            ['status' => ShipmentStatus::DELIVERED->value],
            ['status' => ShipmentStatus::IN_TRANSIT->value],
            $operator->id
        );

        // -------------------------------------------------------------
        // Pengiriman 2: CT-2026-002 (Pelanggan 1 | Jakarta -> Banda Aceh | Dalam Perjalanan, Terlambat Ringan 4 Jam)
        // -------------------------------------------------------------
        $expDep2 = Carbon::parse('2026-11-12 09:00:00');
        $expArr2 = Carbon::parse('2026-11-15 12:00:00');
        $eta2 = Carbon::parse('2026-11-15 16:00:00'); // Terlambat 4 jam -> TINGKAT RENDAH (LOW)

        $shipment2 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-002'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carrierNGL->id,
                'origin_location_id' => $locJakarta->id,
                'destination_location_id' => $locAceh->id,
                'cargo_category' => 'Pharmaceuticals & Medical',
                'total_weight' => 800.00,
                'expected_departure' => $expDep2,
                'expected_arrival' => $expArr2,
                'current_eta' => $eta2,
                'current_status' => ShipmentStatus::IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 4,
                'delay_severity' => DelaySeverity::LOW,
            ]
        );

        $shipment2->items()->delete();
        $shipment2->items()->createMany([
            [
                'item_name' => 'Cold-Chain Vaccine Vials (2°C - 8°C)',
                'cargo_category' => 'Pharmaceuticals',
                'quantity' => 1000,
                'weight' => 120.00,
            ],
            [
                'item_name' => 'Hospital Sterile Disposables & Infusion Kits',
                'cargo_category' => 'Medical Supplies',
                'quantity' => 500,
                'weight' => 680.00,
            ],
        ]);

        $shipment2->trackingEvents()->delete();
        $shipment2->trackingEvents()->createMany([
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Jakarta Central Depo',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Cold-chain shipping manifest generated.',
                'event_timestamp' => Carbon::parse('2026-11-12 09:15:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Tanjung Priok Container Terminal',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Reefer container slot confirmed on KM Nusantara Jaya.',
                'event_timestamp' => Carbon::parse('2026-11-12 14:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locJakarta->id,
                'status' => ShipmentStatus::PICKED_UP,
                'location_name' => 'Tanjung Priok Berth 104',
                'latitude' => $locJakarta->latitude,
                'longitude' => $locJakarta->longitude,
                'description' => 'Reefer container plugged into ship auxiliary power system.',
                'event_timestamp' => Carbon::parse('2026-11-13 08:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'location_name' => 'Strait of Malacca (En Route to Aceh)',
                'latitude' => 3.8500,
                'longitude' => 98.6500,
                'description' => 'Vessel sailing at reduced speed due to severe coastal storm.',
                'event_timestamp' => Carbon::parse('2026-11-14 07:30:00'),
                'created_by' => $operator->id,
            ],
        ]);

        $shipment2->exceptions()->delete();
        $shipment2->exceptions()->create([
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'description' => 'Tropical thunderstorm system off North Sumatra coast reduced cruising speed from 16 knots to 11 knots.',
            'severity' => DelaySeverity::LOW,
            'status' => ExceptionStatus::RESOLVED,
            'created_by' => $operator->id,
            'resolved_by' => $operator->id,
            'resolved_at' => Carbon::parse('2026-11-14 11:30:00'),
        ]);

        Notification::updateOrCreate(
            ['shipment_id' => $shipment2->id, 'title' => 'Minor Weather Delay: CT-2026-002'],
            [
                'user_id' => $customer1->id,
                'message' => 'Shipment CT-2026-002 ETA adjusted by +4 hours due to weather off Sumatra coast. Cold-chain temperatures remain optimal.',
                'is_read' => false,
            ]
        );

        // -------------------------------------------------------------
        // Pengiriman 3: CT-2026-003 (Pelanggan 2 | Tokyo -> Surabaya | Dalam Perjalanan, Terlambat Sedang 18 Jam)
        // -------------------------------------------------------------
        $expDep3 = Carbon::parse('2026-11-10 10:00:00');
        $expArr3 = Carbon::parse('2026-11-18 10:00:00');
        $eta3 = Carbon::parse('2026-11-19 04:00:00'); // Terlambat 18 jam -> TINGKAT SEDANG (MEDIUM)

        $shipment3 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-003'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carrierPCF->id,
                'origin_location_id' => $locTokyo->id,
                'destination_location_id' => $locSurabaya->id,
                'cargo_category' => 'Industrial Machinery',
                'total_weight' => 4350.00,
                'expected_departure' => $expDep3,
                'expected_arrival' => $expArr3,
                'current_eta' => $eta3,
                'current_status' => ShipmentStatus::IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 18,
                'delay_severity' => DelaySeverity::MEDIUM,
            ]
        );

        $shipment3->items()->delete();
        $shipment3->items()->createMany([
            [
                'item_name' => 'High-Precision 6-Axis Robotic Arms',
                'cargo_category' => 'Automation Robotics',
                'quantity' => 8,
                'weight' => 3200.00,
            ],
            [
                'item_name' => 'CNC Multi-Channel Controllers',
                'cargo_category' => 'Industrial Controls',
                'quantity' => 20,
                'weight' => 1150.00,
            ],
        ]);

        $shipment3->trackingEvents()->delete();
        $shipment3->trackingEvents()->createMany([
            [
                'location_id' => $locTokyo->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Tokyo International Container Terminal',
                'latitude' => $locTokyo->latitude,
                'longitude' => $locTokyo->longitude,
                'description' => 'Heavy machinery export declaration filed.',
                'event_timestamp' => Carbon::parse('2026-11-10 10:30:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locTokyo->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Tokyo Port Berth 4',
                'latitude' => $locTokyo->latitude,
                'longitude' => $locTokyo->longitude,
                'description' => 'Flat-rack container stowed on Pacific Star voyage 108W.',
                'event_timestamp' => Carbon::parse('2026-11-11 12:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locTokyo->id,
                'status' => ShipmentStatus::PICKED_UP,
                'location_name' => 'Tokyo Outer Anchorage',
                'latitude' => $locTokyo->latitude,
                'longitude' => $locTokyo->longitude,
                'description' => 'Vessel departed Tokyo Bay heading south-west.',
                'event_timestamp' => Carbon::parse('2026-11-11 18:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'location_name' => 'East China Sea (Off Okinawa)',
                'latitude' => 26.2124,
                'longitude' => 127.6809,
                'description' => 'Typhoon avoidance course plotted; vessel steaming east of scheduled lane.',
                'event_timestamp' => Carbon::parse('2026-11-13 14:00:00'),
                'created_by' => $operator->id,
            ],
        ]);

        $shipment3->exceptions()->delete();
        $shipment3->exceptions()->create([
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'description' => 'Typhoon alert near Okinawa forced maritime rerouting (+18 hours navigation time).',
            'severity' => DelaySeverity::MEDIUM,
            'status' => ExceptionStatus::INVESTIGATING,
            'created_by' => $operator->id,
            'resolved_by' => null,
            'resolved_at' => null,
        ]);

        Notification::updateOrCreate(
            ['shipment_id' => $shipment3->id, 'title' => 'Weather Reroute: CT-2026-003'],
            [
                'user_id' => $customer2->id,
                'message' => 'Shipment CT-2026-003 updated: Typhoon detour added approximately 18 hours to ETA. New arrival: 2026-11-19 04:00.',
                'is_read' => false,
            ]
        );

        // -------------------------------------------------------------
        // Pengiriman 4: CT-2026-004 (Pelanggan 2 | Bangkok -> Jakarta | Dalam Perjalanan, Terlambat Berat 36 Jam)
        // -------------------------------------------------------------
        $expDep4 = Carbon::parse('2026-11-08 09:00:00');
        $expArr4 = Carbon::parse('2026-11-14 14:00:00');
        $eta4 = Carbon::parse('2026-11-16 02:00:00'); // Terlambat 36 jam -> TINGKAT TINGGI (HIGH)

        $shipment4 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-004'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carrierPCF->id,
                'origin_location_id' => $locBangkok->id,
                'destination_location_id' => $locJakarta->id,
                'cargo_category' => 'Automotive & Batteries',
                'total_weight' => 4250.00,
                'expected_departure' => $expDep4,
                'expected_arrival' => $expArr4,
                'current_eta' => $eta4,
                'current_status' => ShipmentStatus::IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 36,
                'delay_severity' => DelaySeverity::HIGH,
            ]
        );

        $shipment4->items()->delete();
        $shipment4->items()->createMany([
            [
                'item_name' => 'Lithium Iron Phosphate (LiFePO4) Battery Packs',
                'cargo_category' => 'Dangerous Goods Class 9',
                'quantity' => 150,
                'weight' => 2400.00,
            ],
            [
                'item_name' => 'High-Torque Transaxle Gear Assemblies',
                'cargo_category' => 'Automotive Parts',
                'quantity' => 400,
                'weight' => 1850.00,
            ],
        ]);

        $shipment4->trackingEvents()->delete();
        $shipment4->trackingEvents()->createMany([
            [
                'location_id' => $locBangkok->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Laem Chabang Logistics Port',
                'latitude' => $locBangkok->latitude,
                'longitude' => $locBangkok->longitude,
                'description' => 'Hazardous cargo declaration registered.',
                'event_timestamp' => Carbon::parse('2026-11-08 09:30:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locBangkok->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Laem Chabang Terminal 2',
                'latitude' => $locBangkok->latitude,
                'longitude' => $locBangkok->longitude,
                'description' => 'Dangerous Goods (DG) container slot secured.',
                'event_timestamp' => Carbon::parse('2026-11-08 15:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locBangkok->id,
                'status' => ShipmentStatus::PICKED_UP,
                'location_name' => 'Laem Chabang DG Yard',
                'latitude' => $locBangkok->latitude,
                'longitude' => $locBangkok->longitude,
                'description' => 'Container loaded and sealed onto feeder vessel.',
                'event_timestamp' => Carbon::parse('2026-11-09 11:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locSingapore->id,
                'status' => ShipmentStatus::IN_TRANSIT,
                'location_name' => 'PSA Singapore Transshipment Gateway',
                'latitude' => $locSingapore->latitude,
                'longitude' => $locSingapore->longitude,
                'description' => 'Container flagged for physical inspection by customs authority.',
                'event_timestamp' => Carbon::parse('2026-11-12 16:00:00'),
                'created_by' => $operator->id,
            ],
        ]);

        $shipment4->exceptions()->delete();
        $shipment4->exceptions()->create([
            'exception_type' => ExceptionType::CUSTOMS_HOLD,
            'description' => 'Customs held container for supplementary UN3480 Lithium Battery MSDS verification and packaging conformity check.',
            'severity' => DelaySeverity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'created_by' => $operator->id,
            'resolved_by' => null,
            'resolved_at' => null,
        ]);

        Notification::updateOrCreate(
            ['shipment_id' => $shipment4->id, 'title' => 'Critical Alert: Customs Hold on CT-2026-004'],
            [
                'user_id' => $customer2->id,
                'message' => 'Shipment CT-2026-004 is held at Singapore Customs for battery compliance review. Expected delay is currently 36 hours.',
                'is_read' => false,
            ]
        );

        // -------------------------------------------------------------
        // Pengiriman 5: CT-2026-005 (Pelanggan 1 | Kuala Lumpur -> Surabaya | Dijemput, Kendala Dokumen Terselesaikan)
        // -------------------------------------------------------------
        $expDep5 = Carbon::parse('2026-11-14 08:00:00');
        $expArr5 = Carbon::parse('2026-11-17 18:00:00');
        $eta5 = Carbon::parse('2026-11-17 18:00:00'); // Tepat waktu -> TIDAK TERLAMBAT (NONE)

        $shipment5 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-005'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carrierCTE->id,
                'origin_location_id' => $locKL->id,
                'destination_location_id' => $locSurabaya->id,
                'cargo_category' => 'Textiles & Apparel',
                'total_weight' => 1570.00,
                'expected_departure' => $expDep5,
                'expected_arrival' => $expArr5,
                'current_eta' => $eta5,
                'current_status' => ShipmentStatus::PICKED_UP,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => DelaySeverity::NONE,
            ]
        );

        $shipment5->items()->delete();
        $shipment5->items()->createMany([
            [
                'item_name' => 'Export Grade Organic Cotton Fabrics',
                'cargo_category' => 'Raw Materials',
                'quantity' => 120,
                'weight' => 950.00,
            ],
            [
                'item_name' => 'Branded Ready-to-Wear Apparel Cartons',
                'cargo_category' => 'Finished Apparel',
                'quantity' => 450,
                'weight' => 620.00,
            ],
        ]);

        $shipment5->trackingEvents()->delete();
        $shipment5->trackingEvents()->createMany([
            [
                'location_id' => $locKL->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Port Klang Freight Terminal',
                'latitude' => $locKL->latitude,
                'longitude' => $locKL->longitude,
                'description' => 'Air bill and packing list logged into CargoTrace.',
                'event_timestamp' => Carbon::parse('2026-11-13 14:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locKL->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Port Klang Cargo Terminal',
                'latitude' => $locKL->latitude,
                'longitude' => $locKL->longitude,
                'description' => 'Freight capacity reserved on express cargo flight.',
                'event_timestamp' => Carbon::parse('2026-11-14 09:30:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locKL->id,
                'status' => ShipmentStatus::PICKED_UP,
                'location_name' => 'Port Klang Apron 3',
                'latitude' => $locKL->latitude,
                'longitude' => $locKL->longitude,
                'description' => 'Cargo palletized and scanned into carrier custody.',
                'event_timestamp' => Carbon::parse('2026-11-14 13:15:00'),
                'created_by' => $operator->id,
            ],
        ]);

        $shipment5->exceptions()->delete();
        $shipment5->exceptions()->create([
            'exception_type' => ExceptionType::DOCUMENTATION_ISSUE,
            'description' => 'HS Code classification typo in commercial invoice resolved with amended export permit.',
            'severity' => DelaySeverity::LOW,
            'status' => ExceptionStatus::RESOLVED,
            'created_by' => $operator->id,
            'resolved_by' => $admin->id,
            'resolved_at' => Carbon::parse('2026-11-14 11:00:00'),
        ]);

        // -------------------------------------------------------------
        // Pengiriman 6: CT-2026-006 (Pelanggan 2 | Surabaya -> Tokyo | Dipesan, Tepat Waktu)
        // -------------------------------------------------------------
        $expDep6 = Carbon::parse('2026-11-16 10:00:00');
        $expArr6 = Carbon::parse('2026-11-23 14:00:00');
        $eta6 = Carbon::parse('2026-11-23 14:00:00'); // Tepat waktu -> TIDAK TERLAMBAT (NONE)

        $shipment6 = Shipment::updateOrCreate(
            ['tracking_number' => 'CT-2026-006'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carrierNGL->id,
                'origin_location_id' => $locSurabaya->id,
                'destination_location_id' => $locTokyo->id,
                'cargo_category' => 'Agricultural Commodities',
                'total_weight' => 8700.00,
                'expected_departure' => $expDep6,
                'expected_arrival' => $expArr6,
                'current_eta' => $eta6,
                'current_status' => ShipmentStatus::BOOKED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => DelaySeverity::NONE,
            ]
        );

        $shipment6->items()->delete();
        $shipment6->items()->createMany([
            [
                'item_name' => 'Specialty Arabica Green Coffee Beans (Gayo & Ijen)',
                'cargo_category' => 'Agricultural Commodity',
                'quantity' => 120,
                'weight' => 7200.00,
            ],
            [
                'item_name' => 'Organic Whole Nutmeg & Banda Mace',
                'cargo_category' => 'Spices',
                'quantity' => 50,
                'weight' => 1500.00,
            ],
        ]);

        $shipment6->trackingEvents()->delete();
        $shipment6->trackingEvents()->createMany([
            [
                'location_id' => $locSurabaya->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => 'Tanjung Perak Port Hub',
                'latitude' => $locSurabaya->latitude,
                'longitude' => $locSurabaya->longitude,
                'description' => 'Fumigation and phytosanitary certificates filed for export to Japan.',
                'event_timestamp' => Carbon::parse('2026-11-14 10:00:00'),
                'created_by' => $operator->id,
            ],
            [
                'location_id' => $locSurabaya->id,
                'status' => ShipmentStatus::BOOKED,
                'location_name' => 'Tanjung Perak Container Yard',
                'latitude' => $locSurabaya->latitude,
                'longitude' => $locSurabaya->longitude,
                'description' => 'Secured 20ft food-grade moisture-controlled container.',
                'event_timestamp' => Carbon::parse('2026-11-14 12:30:00'),
                'created_by' => $operator->id,
            ],
        ]);

        AuditLog::record(
            'CREATE_SHIPMENT',
            $shipment6,
            [
                'tracking_number' => $shipment6->tracking_number,
                'origin' => $locSurabaya->city,
                'destination' => $locTokyo->city,
                'status' => ShipmentStatus::BOOKED->value,
            ],
            null,
            $operator->id
        );
    }
}

