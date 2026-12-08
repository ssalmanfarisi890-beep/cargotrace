<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3MasterDataAndShipmentTest extends TestCase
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
     * Manajemen Ekspedisi: Hanya Admin yang dapat mengakses.
     */
    public function test_admin_can_access_carrier_index(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $response = $this->actingAs($admin)->get('/admin/carriers');
        $response->assertStatus(200);
        $response->assertSee('CargoTrace Express');
    }

    public function test_non_admins_cannot_access_carrier_management(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        $this->actingAs($operator)->get('/admin/carriers')->assertStatus(403);
        $this->actingAs($customer)->get('/admin/carriers')->assertStatus(403);
    }

    public function test_admin_can_create_carrier(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();

        $response = $this->actingAs($admin)->post('/admin/carriers', [
            'name' => 'Trans-Ocean Shipping Line',
            'code' => 'tosl',
            'type' => 'Ocean Freight',
            'description' => 'Container vessels across Southeast Asia',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/admin/carriers');
        $response->assertSessionHas('success');

        $carrier = Carrier::where('code', 'TOSL')->first();
        $this->assertNotNull($carrier);
        $this->assertSame('Trans-Ocean Shipping Line', $carrier->name);
        $this->assertTrue($carrier->is_active);

        // Verifikasi pencatatan log audit
        $log = AuditLog::where('action', 'carrier.created')
            ->where('auditable_id', $carrier->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_safe_delete_blocks_deletion_of_carrier_with_shipments(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $carrier = Carrier::where('code', 'CTE')->first();

        $this->assertTrue($carrier->shipments()->exists());

        $response = $this->actingAs($admin)->delete("/admin/carriers/{$carrier->id}");
        $response->assertRedirect('/admin/carriers');
        $response->assertSessionHas('error');

        // Ekspedisi harus tetap ada di database
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id]);
    }

    public function test_carrier_without_shipments_can_be_safely_deleted(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $carrier = Carrier::create([
            'name' => 'Temporary Cargo',
            'code' => 'TMP',
            'type' => 'Land Trucking',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->delete("/admin/carriers/{$carrier->id}");
        $response->assertRedirect('/admin/carriers');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);

        // Verifikasi pencatatan log audit
        $log = AuditLog::where('action', 'carrier.deleted')
            ->where('auditable_id', $carrier->id)
            ->first();
        $this->assertNotNull($log);
    }

    /**
     * Manajemen Lokasi: Hanya Admin yang dapat mengakses.
     */
    public function test_admin_can_access_location_index(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $response = $this->actingAs($admin)->get('/admin/locations');
        $response->assertStatus(200);
        $response->assertSee('Jakarta');
    }

    public function test_non_admins_cannot_access_location_management(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        $this->actingAs($operator)->get('/admin/locations')->assertStatus(403);
        $this->actingAs($customer)->get('/admin/locations')->assertStatus(403);
    }

    public function test_safe_delete_blocks_deletion_of_used_location(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $location = Location::where('city', 'Jakarta')->first();

        $this->assertTrue($location->originShipments()->exists());

        $response = $this->actingAs($admin)->delete("/admin/locations/{$location->id}");
        $response->assertRedirect('/admin/locations');
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }

    public function test_unused_location_can_be_deleted(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $location = Location::create([
            'name' => 'Denpasar Air Terminal',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
            'latitude' => -8.7482,
            'longitude' => 115.1672,
        ]);

        $response = $this->actingAs($admin)->delete("/admin/locations/{$location->id}");
        $response->assertRedirect('/admin/locations');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);

        $log = AuditLog::where('action', 'location.deleted')
            ->where('auditable_id', $location->id)
            ->first();
        $this->assertNotNull($log);
    }

    /**
     * Manajemen Pengiriman & Kebijakan Otorisasi.
     */
    public function test_customer_cannot_access_shipment_creation(): void
    {
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $this->actingAs($customer)->get('/shipments/create')->assertStatus(403);
    }

    public function test_operator_can_create_shipment_with_items_and_automatic_weight(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $carrier = Carrier::where('code', 'CTE')->first();
        $origin = Location::where('city', 'Jakarta')->first();
        $dest = Location::where('city', 'Surabaya')->first();

        $items = [
            [
                'item_name' => 'High-Capacity Power Banks',
                'cargo_category' => 'Consumer Electronics',
                'quantity' => 100,
                'weight' => 2.5, // 100 * 2.5 = 250 kg
            ],
            [
                'item_name' => 'Ruggedized USB Cables',
                'cargo_category' => 'Accessories',
                'quantity' => 500,
                'weight' => 0.2, // 500 * 0.2 = 100 kg
            ],
        ];

        // Total berat yang diharapkan = 350.00 kg
        // Nomor resi berikutnya yang diharapkan = CT-2026-007 (karena 001..006 sudah ada)
        $response = $this->actingAs($operator)->post('/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_category' => 'Electronics & Accessories',
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'items' => $items,
        ]);

        $shipment = Shipment::where('tracking_number', 'CT-2026-007')->first();
        $this->assertNotNull($shipment);

        $response->assertRedirect("/shipments/{$shipment->id}");

        $this->assertSame(350.00, (float) $shipment->total_weight);
        $this->assertSame(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertSame(DelaySeverity::NONE, $shipment->delay_severity);
        $this->assertFalse($shipment->is_delayed);
        $this->assertCount(2, $shipment->items);

        // Titik pantau awal pelacakan harus terbentuk
        $initialEvent = $shipment->trackingEvents()->first();
        $this->assertNotNull($initialEvent);
        $this->assertSame(ShipmentStatus::CREATED, $initialEvent->status);
        $this->assertSame($origin->id, $initialEvent->location_id);

        // Verifikasi log audit
        $log = AuditLog::where('action', 'shipment.created')
            ->where('auditable_id', $shipment->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($operator->id, $log->user_id);
    }

    public function test_cannot_update_delivered_shipment(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $delivered = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();

        $response = $this->actingAs($operator)->get("/shipments/{$delivered->id}/edit");
        $response->assertStatus(403);
    }

    public function test_cannot_delete_in_transit_shipment(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $inTransit = Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->first();

        $response = $this->actingAs($admin)->delete("/shipments/{$inTransit->id}");
        $response->assertStatus(403);
    }

    /**
     * Isolasi Data Pelanggan & Pencarian/Filter Sisi Server.
     */
    public function test_customer_can_only_view_and_search_their_own_shipments(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();

        // Pelanggan 1 memiliki resi CT-2026-001, CT-2026-002, CT-2026-005
        // Pelanggan 2 memiliki resi CT-2026-003, CT-2026-004, CT-2026-006

        // 1. Daftar kargo umum
        $response = $this->actingAs($customer1)->get('/shipments');
        $response->assertStatus(200);
        $response->assertSee('CT-2026-001');
        $response->assertDontSee('CT-2026-003');

        // 2. Cari nomor resi milik Pelanggan 2 -> harus mengembalikan hasil kosong
        $searchResponse = $this->actingAs($customer1)->get('/shipments?search=CT-2026-003');
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('No shipments found matching');
        $this->assertCount(0, $searchResponse->viewData('shipments'));

        // 3. Cari nomor resi milik sendiri -> harus mengembalikan hasil
        $ownSearch = $this->actingAs($customer1)->get('/shipments?search=CT-2026-001');
        $ownSearch->assertStatus(200);
        $ownSearch->assertSee('CT-2026-001');

        // 4. Manipulasi URL: akses langsung ID kargo Pelanggan 2 -> 403 Terlarang (Forbidden)
        $customer2Shipment = Shipment::where('tracking_number', 'CT-2026-003')->first();
        $this->actingAs($customer1)->get("/shipments/{$customer2Shipment->id}")->assertStatus(403);
    }

    public function test_filter_and_sorting_on_shipments(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();

        // Filter berdasarkan status DELIVERED
        $resStatus = $this->actingAs($admin)->get('/shipments?status=DELIVERED');
        $resStatus->assertStatus(200);
        $resStatus->assertSee('CT-2026-001');
        $resStatus->assertDontSee('CT-2026-002'); // Status IN_TRANSIT

        // Filter berdasarkan keterlambatan
        $resDelayed = $this->actingAs($admin)->get('/shipments?is_delayed=1');
        $resDelayed->assertStatus(200);
        $resDelayed->assertSee('CT-2026-002'); // Terlambat (4 jam)
        $resDelayed->assertDontSee('CT-2026-001'); // Tepat waktu

        // Pengurutan data terlama
        $resOldest = $this->actingAs($admin)->get('/shipments?sort=oldest');
        $resOldest->assertStatus(200);
    }
}
