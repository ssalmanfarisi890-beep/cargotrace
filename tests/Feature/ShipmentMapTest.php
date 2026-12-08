<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ShipmentMapService;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UserSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            ShipmentSeeder::class,
        ]);
    }

    /**
     * Skenario 1: Admin membuka detail / peta shipment.
     */
    public function test_admin_can_view_shipment_details_and_map(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $shipment = Shipment::where('tracking_number', 'CT-2026-001')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));

        $response->assertStatus(200);
        $response->assertViewHas('mapData');

        $mapData = $response->viewData('mapData');
        $this->assertTrue($mapData['has_map_data']);
        $this->assertEquals('CT-2026-001', $mapData['tracking_number']);
        $this->assertNotEmpty($mapData['events']);

        $response->assertSee('Shipment Route &amp; Transit Map', false);
        $response->assertSee('id="shipment-map"', false);
        $response->assertSee('OpenStreetMap');
    }

    /**
     * Skenario 2: Operator membuka detail / peta shipment.
     */
    public function test_operator_can_view_shipment_details_and_map(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::where('tracking_number', 'CT-2026-002')->firstOrFail();

        $response = $this->actingAs($operator)->get(route('shipments.show', $shipment));

        $response->assertStatus(200);
        $response->assertViewHas('mapData');

        $mapData = $response->viewData('mapData');
        $this->assertTrue($mapData['has_map_data']);
        $this->assertNotNull($mapData['latest_location']);

        $response->assertSee('id="shipment-map"', false);
    }

    /**
     * Skenario 3: Customer membuka detail / peta shipment miliknya.
     */
    public function test_customer_can_view_own_shipment_details_and_map(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $shipment1 = Shipment::where('tracking_number', 'CT-2026-001')->firstOrFail();

        // CT-2026-001 dimiliki oleh Pelanggan 1
        $this->assertEquals($customer1->id, $shipment1->customer_id);

        $response = $this->actingAs($customer1)->get(route('shipments.show', $shipment1));

        $response->assertStatus(200);
        $response->assertViewHas('mapData');

        $mapData = $response->viewData('mapData');
        $this->assertTrue($mapData['has_map_data']);
        $response->assertSee('id="shipment-map"', false);
    }

    /**
     * Skenario 4: Customer mencoba mengakses shipment milik customer lain harus 403 Forbidden.
     */
    public function test_customer_cannot_access_another_customer_shipment_map_returns_403(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $shipment3 = Shipment::where('tracking_number', 'CT-2026-003')->firstOrFail();

        // CT-2026-003 milik Pelanggan 2, bukan Pelanggan 1
        $this->assertNotEquals($customer1->id, $shipment3->customer_id);

        $response = $this->actingAs($customer1)->get(route('shipments.show', $shipment3));

        $response->assertStatus(403);
    }

    /**
     * Skenario 5: Shipment dengan multi-city tracking events menghasilkan $mapData berurutan kronologis.
     */
    public function test_multicity_tracking_events_produce_chronological_ordered_map_data(): void
    {
        $shipment1 = Shipment::where('tracking_number', 'CT-2026-001')->firstOrFail();
        $mapService = app(ShipmentMapService::class);

        $mapData = $mapService->buildMapData($shipment1);

        $this->assertTrue($mapData['has_map_data']);
        $this->assertCount(5, $mapData['events']);

        // Periksa urutan kronologis titik pantau
        $timestamps = array_map(fn ($e) => $e['event_timestamp'], $mapData['events']);
        $sortedTimestamps = $timestamps;
        sort($sortedTimestamps);
        $this->assertEquals($sortedTimestamps, $timestamps);

        // Periksa properti titik pantau
        foreach ($mapData['events'] as $event) {
            $this->assertArrayHasKey('id', $event);
            $this->assertArrayHasKey('location_name', $event);
            $this->assertArrayHasKey('status', $event);
            $this->assertArrayHasKey('event_timestamp', $event);
            $this->assertArrayHasKey('description', $event);
            $this->assertArrayHasKey('latitude', $event);
            $this->assertArrayHasKey('longitude', $event);
            $this->assertIsFloat($event['latitude']);
            $this->assertIsFloat($event['longitude']);
        }

        // Pastikan latest_location sesuai dengan titik terakhir (Terminal pelabuhan Singapura)
        $this->assertNotNull($mapData['latest_location']);
        $this->assertEquals('event', $mapData['latest_location']['type']);
        $this->assertFalse($mapData['latest_location']['is_origin_fallback']);
        $this->assertEquals('PSA Singapore Transshipment Gateway', $mapData['latest_location']['location_name']);

        // Periksa koordinat garis rute (polyline)
        $this->assertCount(5, $mapData['polyline_coordinates']);
    }

    /**
     * Skenario 6: Tracking event tanpa koordinat dilewati dengan aman dan skipped_events_count bertambah.
     */
    public function test_tracking_events_without_valid_coordinates_are_safely_skipped(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $carrier = Carrier::first();
        $origin = Location::where('city', 'Jakarta')->first();
        $dest = Location::where('city', 'Surabaya')->first();

        // Buat data pengiriman uji coba
        $shipment = Shipment::create([
            'tracking_number' => 'CT-2026-TEST-MAP',
            'customer_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_category' => 'General Cargo',
            'total_weight' => 100.0,
            'expected_departure' => Carbon::now()->addDay(),
            'expected_arrival' => Carbon::now()->addDays(3),
            'current_eta' => Carbon::now()->addDays(3),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Titik 1: Koordinat valid
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $origin->id,
            'status' => ShipmentStatus::PICKED_UP,
            'location_name' => 'Valid Origin Hub',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'description' => 'Valid coordinates checkpoint',
            'event_timestamp' => Carbon::now()->subHours(5),
            'created_by' => $admin->id,
        ]);

        // Titik 2: Koordinat kosong (null)
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => null,
            'status' => ShipmentStatus::IN_TRANSIT,
            'location_name' => 'Virtual Customs Clearance',
            'latitude' => null,
            'longitude' => null,
            'description' => 'Customs digital verification checkpoint',
            'event_timestamp' => Carbon::now()->subHours(3),
            'created_by' => $admin->id,
        ]);

        // Titik 3: Garis lintang di luar batas valid (> 90.0)
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => null,
            'status' => ShipmentStatus::IN_TRANSIT,
            'location_name' => 'Corrupted GPS Sensor',
            'latitude' => 185.0,
            'longitude' => 110.0,
            'description' => 'Faulty GPS sensor reading',
            'event_timestamp' => Carbon::now()->subHours(1),
            'created_by' => $admin->id,
        ]);

        $mapService = app(ShipmentMapService::class);
        $mapData = $mapService->buildMapData($shipment);

        // Pastikan terdapat 1 titik valid dan 2 titik dilewati
        $this->assertCount(1, $mapData['events']);
        $this->assertEquals(2, $mapData['skipped_events_count']);
        $this->assertTrue($mapData['has_map_data']);

        // Pastikan tampilan web menampilkan pemberitahuan titik dilewati
        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));
        $response->assertStatus(200);
        $response->assertSee('2 tracking event tanpa koordinat valid dilewati dari peta.');
    }

    /**
     * Skenario 7: Shipment tanpa data koordinat sama sekali menghasilkan has_map_data === false dan menampilkan pesan fallback tanpa error 500.
     */
    public function test_shipment_without_any_coordinates_returns_has_map_data_false_and_renders_fallback(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $carrier = Carrier::first();

        // Buat data lokasi dengan koordinat di luar rentang valid GPS (-90..90, -180..180)
        $noCoordOrigin = Location::create([
            'name' => 'Unmapped Virtual Origin',
            'city' => 'Digital City',
            'country' => 'Cloud',
            'latitude' => 95.0000,
            'longitude' => 195.0000,
        ]);

        $noCoordDest = Location::create([
            'name' => 'Unmapped Virtual Destination',
            'city' => 'Cyber City',
            'country' => 'Cloud',
            'latitude' => -95.0000,
            'longitude' => -195.0000,
        ]);

        $shipmentNoCoords = Shipment::create([
            'tracking_number' => 'CT-2026-UNMAPPED',
            'customer_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $noCoordOrigin->id,
            'destination_location_id' => $noCoordDest->id,
            'cargo_category' => 'Digital Licenses',
            'total_weight' => 5.0,
            'expected_departure' => Carbon::now()->addDay(),
            'expected_arrival' => Carbon::now()->addDays(2),
            'current_eta' => Carbon::now()->addDays(2),
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Tidak ada titik pantau, dan lokasi memiliki koordinat tidak valid
        $mapService = app(ShipmentMapService::class);
        $mapData = $mapService->buildMapData($shipmentNoCoords);

        $this->assertFalse($mapData['has_map_data']);
        $this->assertNull($mapData['latest_location']);
        $this->assertEmpty($mapData['events']);

        // Permintaan web harus mengembalikan HTTP 200 tanpa error 500, dan menampilkan fallback kondisi kosong
        $response = $this->actingAs($admin)->get(route('shipments.show', $shipmentNoCoords));

        $response->assertStatus(200);
        $response->assertSee('No Location Coordinates Available');
        $response->assertSee('Belum ada data koordinat lokasi geografis yang valid');
        $response->assertDontSee('id="shipment-map"', false);
    }
}
