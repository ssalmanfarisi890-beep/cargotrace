<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ShipmentService;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4TrackingTest extends TestCase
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
     * Menguji siklus hidup pelacakan Multi-Kota lengkap:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT (Jakarta) -> IN_TRANSIT (Singapura) -> IN_TRANSIT (Tokyo) -> DELIVERED (Tokyo).
     */
    public function test_multicity_tracking_lifecycle_success(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $locJakarta = Location::where('city', 'Jakarta')->first();
        $locSingapore = Location::where('city', 'Singapore')->first();
        $locTokyo = Location::where('city', 'Tokyo')->first();

        // 1. Buat data pengiriman baru berstatus CREATED
        $shipmentService = app(ShipmentService::class);
        $baseTime = now();

        $shipment = $shipmentService->createShipment([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $locJakarta->id,
            'destination_location_id' => $locTokyo->id,
            'cargo_category' => 'High-Tech Optics',
            'expected_departure' => $baseTime->copy()->addDay(),
            'expected_arrival' => $baseTime->copy()->addDays(5),
            'current_eta' => $baseTime->copy()->addDays(5),
        ], [
            [
                'item_name' => 'Industrial Lens Modules',
                'cargo_category' => 'Optics',
                'quantity' => 10,
                'weight' => 25.0,
            ]
        ]);

        $this->assertEquals(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertCount(1, $shipment->trackingEvents); // Titik pantau awal status CREATED

        // 2. Transisi CREATED -> BOOKED (Hub Jakarta)
        $time1 = $baseTime->copy()->addHours(1);
        $res1 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::BOOKED->value,
            'location_id' => $locJakarta->id,
            'event_timestamp' => $time1->format('Y-m-d H:i'),
            'description' => 'Air cargo space booked on flight CT-801 departing CGK.',
        ]);
        $res1->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::BOOKED, $shipment->current_status);

        // 3. Transisi BOOKED -> PICKED_UP (Hub Jakarta)
        $time2 = $time1->copy()->addHours(2);
        $res2 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::PICKED_UP->value,
            'location_id' => $locJakarta->id,
            'event_timestamp' => $time2->format('Y-m-d H:i'),
            'description' => 'Cargo picked up from shipper and cleared export security scan.',
        ]);
        $res2->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::PICKED_UP, $shipment->current_status);

        // 4. Transisi PICKED_UP -> IN_TRANSIT (Hub Keberangkatan Jakarta)
        $time3 = $time2->copy()->addHours(3);
        $res3 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $locJakarta->id,
            'event_timestamp' => $time3->format('Y-m-d H:i'),
            'description' => 'Departed from Jakarta Soekarno-Hatta Hub aboard flight CT-801.',
        ]);
        $res3->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->current_status);

        // 5. IN_TRANSIT -> IN_TRANSIT (Titik pantau transit Multi-Kota: Hub Singapura)
        $time4 = $time3->copy()->addHours(4);
        $res4 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $locSingapore->id,
            'event_timestamp' => $time4->format('Y-m-d H:i'),
            'description' => 'Transit arrival at Singapore Changi Cargo Mega Terminal. Customs transit bonded.',
        ]);
        $res4->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->current_status);

        // 6. IN_TRANSIT -> IN_TRANSIT (Titik pantau transit Multi-Kota: Hub Kedatangan Tokyo)
        $time5 = $time4->copy()->addHours(6);
        $res5 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $locTokyo->id,
            'event_timestamp' => $time5->format('Y-m-d H:i'),
            'description' => 'Arrived at Tokyo Narita Hub. Cleared import customs inspection.',
        ]);
        $res5->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->current_status);

        // 7. IN_TRANSIT -> DELIVERED (Pengantaran akhir di lokasi tujuan Tokyo)
        $time6 = $time5->copy()->addHours(3);
        $res6 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::DELIVERED->value,
            'location_id' => $locTokyo->id,
            'event_timestamp' => $time6->format('Y-m-d H:i'),
            'description' => 'Consignment successfully delivered to consignee recipient in Tokyo.',
        ]);
        $res6->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::DELIVERED, $shipment->current_status);

        // Pastikan semua titik pantau tersimpan beserta koordinatnya
        $events = $shipment->trackingEvents()->orderBy('event_timestamp', 'asc')->get();
        $this->assertCount(7, $events);

        // Pastikan koordinat titik pantau sesuai dengan data Location
        $singaporeEvent = $events->firstWhere('location_id', $locSingapore->id);
        $this->assertNotNull($singaporeEvent);
        $this->assertEquals($locSingapore->name, $singaporeEvent->location_name);
        $this->assertEquals($locSingapore->latitude, $singaporeEvent->latitude);
        $this->assertEquals($locSingapore->longitude, $singaporeEvent->longitude);

        $tokyoEvents = $events->where('location_id', $locTokyo->id);
        $this->assertCount(2, $tokyoEvents);
        foreach ($tokyoEvents as $tEvent) {
            $this->assertEquals($locTokyo->name, $tEvent->location_name);
            $this->assertEquals($locTokyo->latitude, $tEvent->latitude);
            $this->assertEquals($locTokyo->longitude, $tEvent->longitude);
        }

        // Pastikan log audit terbentuk dengan benar
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'action' => 'shipment.status_updated',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => TrackingEvent::class,
            'action' => 'tracking_event.created',
        ]);
    }

    /**
     * Menguji penolakan transisi status yang tidak valid:
     * - CREATED -> DELIVERED (melewati tahapan BOOKED/PICKED_UP/IN_TRANSIT)
     * - IN_TRANSIT -> PICKED_UP (mundur ke status sebelumnya)
     */
    public function test_invalid_status_transitions_are_rejected(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $location = Location::first();

        $shipment = app(ShipmentService::class)->createShipment([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $location->id,
            'destination_location_id' => $location->id,
            'cargo_category' => 'General',
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(3),
        ], [
            ['item_name' => 'Demo Box', 'quantity' => 1, 'weight' => 5.0]
        ]);

        // Percobaan CREATED -> DELIVERED (transisi tidak valid)
        $resInvalid1 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::DELIVERED->value,
            'location_id' => $location->id,
            'event_timestamp' => now()->addHour()->format('Y-m-d H:i'),
            'description' => 'Skipping all lifecycle steps directly to delivered.',
        ]);

        $resInvalid1->assertSessionHasErrors('status');
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::CREATED, $shipment->current_status);

        // Lanjutkan transisi yang sah ke BOOKED -> PICKED_UP -> IN_TRANSIT
        $shipment->current_status = ShipmentStatus::IN_TRANSIT;
        $shipment->save();

        // Percobaan IN_TRANSIT -> PICKED_UP (transisi mundur tidak diizinkan)
        $resInvalid2 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::PICKED_UP->value,
            'location_id' => $location->id,
            'event_timestamp' => now()->addHours(2)->format('Y-m-d H:i'),
            'description' => 'Trying to regress status backwards.',
        ]);

        $resInvalid2->assertSessionHasErrors('status');
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->current_status);
    }

    /**
     * Menguji penambahan titik pantau pada kargo DELIVERED dicegah dengan status 403 atau validasi.
     */
    public function test_cannot_add_tracking_event_to_delivered_shipment(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $deliveredShipment = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();
        $location = Location::first();

        $response = $this->actingAs($operator)->post("/shipments/{$deliveredShipment->id}/tracking-events", [
            'status' => ShipmentStatus::DELIVERED->value,
            'location_id' => $location->id,
            'event_timestamp' => now()->addHour()->format('Y-m-d H:i'),
            'description' => 'Trying to add event to already delivered shipment.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji validasi waktu kronologis:
     * Waktu kejadian titik pantau tidak boleh lebih lampau dari titik pantau sebelumnya.
     */
    public function test_non_chronological_timestamp_is_rejected(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $location = Location::first();

        $shipment = app(ShipmentService::class)->createShipment([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $location->id,
            'destination_location_id' => $location->id,
            'cargo_category' => 'Electronics',
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(3),
        ], [
            ['item_name' => 'Sensors', 'quantity' => 5, 'weight' => 10.0]
        ]);

        // Tambah titik pantau pada +2 jam
        $checkpointTime = now()->addHours(2);
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::BOOKED->value,
            'location_id' => $location->id,
            'event_timestamp' => $checkpointTime->format('Y-m-d H:i'),
            'description' => 'Valid booked checkpoint.',
        ])->assertRedirect();

        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::BOOKED, $shipment->current_status);

        // Upaya menambah titik pantau berikutnya pada +1 jam (lebih lampau dari titik sebelumnya!)
        $earlierTime = now()->addHour();
        $resBackwards = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::PICKED_UP->value,
            'location_id' => $location->id,
            'event_timestamp' => $earlierTime->format('Y-m-d H:i'),
            'description' => 'Backdated checkpoint timestamp.',
        ]);

        $resBackwards->assertSessionHasErrors('event_timestamp');
    }

    /**
     * Menguji otorisasi: Pelanggan tidak dapat menambah titik pantau (harus 403).
     */
    public function test_customer_cannot_post_tracking_events(): void
    {
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $shipment = Shipment::where('customer_id', $customer->id)->where('current_status', '!=', ShipmentStatus::DELIVERED)->first();
        if (! $shipment) {
            $shipment = Shipment::first();
            $shipment->customer_id = $customer->id;
            $shipment->current_status = ShipmentStatus::CREATED;
            $shipment->save();
        }

        $location = Location::first();

        $response = $this->actingAs($customer)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::BOOKED->value,
            'location_id' => $location->id,
            'event_timestamp' => now()->addHour()->format('Y-m-d H:i'),
            'description' => 'Unauthorized customer trying to log checkpoint.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji Pelanggan tidak dapat melihat kargo milik pelanggan lain (403).
     */
    public function test_customer_cannot_view_other_customers_shipment(): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->take(2)->get();
        $customer1 = $customers[0];
        $customer2 = $customers[1];

        $shipmentCust1 = Shipment::where('customer_id', $customer1->id)->first();

        $response = $this->actingAs($customer2)->get("/shipments/{$shipmentCust1->id}");
        $response->assertStatus(403);
    }

    /**
     * Menguji Operator tidak dapat mengubah catatan titik pantau (khusus Admin).
     */
    public function test_operator_cannot_update_tracking_event_description(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $event = TrackingEvent::first();

        $response = $this->actingAs($operator)->patch("/tracking-events/{$event->id}", [
            'description' => 'Unauthorized update by operator.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji Admin dapat mengubah deskripsi peristiwa tanpa mengubah kronologi, dan log audit tercatat.
     */
    public function test_admin_can_update_tracking_event_description_with_audit_log(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $event = TrackingEvent::first();
        $originalStatus = $event->status;
        $originalTimestamp = $event->event_timestamp;

        $newDescription = 'Corrected remarks by supervisor: customs hold resolved without penalty.';

        $response = $this->actingAs($admin)->patch("/tracking-events/{$event->id}", [
            'description' => $newDescription,
        ]);

        $response->assertRedirect(route('shipments.show', $event->shipment_id));
        $event->refresh();

        $this->assertEquals($newDescription, $event->description);
        $this->assertEquals($originalStatus, $event->status);
        $this->assertEquals($originalTimestamp->toDateTimeString(), $event->event_timestamp->toDateTimeString());

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => TrackingEvent::class,
            'auditable_id' => $event->id,
            'action' => 'tracking_event.updated',
            'user_id' => $admin->id,
        ]);
    }

    /**
     * Menguji Pencarian Nomor Resi untuk Isolasi Data Pelanggan:
     * - Pelanggan mencari resi miliknya: diarahkan ke detail pengiriman
     * - Pelanggan mencari resi milik orang lain: menampilkan pesan tidak ditemukan yang aman
     */
    public function test_tracking_number_search_for_customer_isolation(): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->take(2)->get();
        $customer1 = $customers[0];
        $customer2 = $customers[1];

        $shipment1 = Shipment::where('customer_id', $customer1->id)->first();
        $shipment2 = Shipment::where('customer_id', $customer2->id)->first();

        // Pelanggan 1 mencari nomor resi miliknya sendiri -> Berhasil
        $res1 = $this->actingAs($customer1)->get("/track?tracking_number={$shipment1->tracking_number}");
        $res1->assertRedirect(route('shipments.show', $shipment1));

        // Pelanggan 1 mencari resi Pelanggan 2 -> Pesan tidak ditemukan (tanpa membocorkan data)
        $res2 = $this->actingAs($customer1)->get("/track?tracking_number={$shipment2->tracking_number}");
        $res2->assertSessionHas('error');
    }

    /**
     * Menguji Pencarian Nomor Resi untuk Admin dan Operator:
     * - Admin dan Operator dapat menemukan kargo milik pelanggan mana pun.
     * - Nomor resi yang tidak terdaftar mengembalikan pesan kesalahan.
     */
    public function test_tracking_number_search_for_admin_and_operator(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::first();

        // Admin menemukan pengiriman kargo
        $resAdmin = $this->actingAs($admin)->get("/track?tracking_number={$shipment->tracking_number}");
        $resAdmin->assertRedirect(route('shipments.show', $shipment));

        // Operator menemukan pengiriman kargo
        $resOperator = $this->actingAs($operator)->get("/track?tracking_number={$shipment->tracking_number}");
        $resOperator->assertRedirect(route('shipments.show', $shipment));

        // Pencarian resi yang tidak terdaftar
        $resUnknown = $this->actingAs($admin)->get("/track?tracking_number=CT-9999-999");
        $resUnknown->assertSessionHas('error');
    }

    /**
     * Menguji elemen antarmuka pada shipments.show:
     * - Admin dan Operator melihat formulir Tambah Titik Pantau jika status belum DELIVERED.
     * - Pelanggan TIDAK melihat formulir (hanya garis waktu baca).
     * - Jika kargo sudah DELIVERED, Admin/Operator tidak lagi melihat formulir tersebut.
     */
    public function test_ui_timeline_rendering_and_authorization(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        $activeShipment = Shipment::where('customer_id', $customer->id)
            ->where('current_status', '!=', ShipmentStatus::DELIVERED)
            ->first();

        if (! $activeShipment) {
            $activeShipment = Shipment::where('current_status', '!=', ShipmentStatus::DELIVERED)->first();
            $activeShipment->customer_id = $customer->id;
            $activeShipment->save();
        }

        // 1. Admin melihat formulir penambahan
        $resAdmin = $this->actingAs($admin)->get("/shipments/{$activeShipment->id}");
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('Record New Tracking Checkpoint');
        $resAdmin->assertSee('Multi-City Tracking Timeline');

        // 2. Operator melihat formulir penambahan
        $resOperator = $this->actingAs($operator)->get("/shipments/{$activeShipment->id}");
        $resOperator->assertStatus(200);
        $resOperator->assertSee('Record New Tracking Checkpoint');

        // 3. Pelanggan melihat kronologi hanya-baca, TANPA formulir penambahan
        $resCustomer = $this->actingAs($customer)->get("/shipments/{$activeShipment->id}");
        $resCustomer->assertStatus(200);
        $resCustomer->assertSee('Multi-City Tracking Timeline');
        $resCustomer->assertDontSee('Record New Tracking Checkpoint');

        // 4. Kargo terkirim: Formulir juga tidak ditampilkan untuk Admin
        $deliveredShipment = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();
        $resDelivered = $this->actingAs($admin)->get("/shipments/{$deliveredShipment->id}");
        $resDelivered->assertStatus(200);
        $resDelivered->assertDontSee('Record New Tracking Checkpoint');
        $resDelivered->assertSee('Consignment Delivered');
    }
}
