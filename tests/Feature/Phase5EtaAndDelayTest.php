<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5EtaAndDelayTest extends TestCase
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
     * Menguji perhitungan keterlambatan deterministik untuk seluruh tingkat keparahan: NONE, LOW, MEDIUM, HIGH, dan jam pecahan.
     */
    public function test_deterministic_delay_evaluation_tiers(): void
    {
        $etaService = app(EtaService::class);
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $location = Location::first();

        $expectedArrival = Carbon::now()->addDays(2);

        $shipment = Shipment::create([
            'tracking_number' => 'CT-TEST-ETA-01',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $location->id,
            'destination_location_id' => $location->id,
            'cargo_category' => 'Precision Tools',
            'total_weight' => 120.00,
            'expected_departure' => $expectedArrival->copy()->subDays(2),
            'expected_arrival' => $expectedArrival,
            'current_eta' => $expectedArrival->copy(),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Skenario 1: Tepat waktu (current_eta <= expected_arrival) -> NONE
        $shipment->current_eta = $expectedArrival->copy()->subHours(2);
        $etaService->evaluateDelay($shipment);
        $this->assertFalse($shipment->is_delayed);
        $this->assertEquals(0, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::NONE, $shipment->delay_severity);

        // Skenario 2: Keterlambatan pecahan jam (15 menit lewat kedatangan) -> Dibulatkan ke atas jadi 1 jam, LOW
        $shipment->current_eta = $expectedArrival->copy()->addMinutes(15);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(1, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Skenario 3: Tingkat LOW (terlambat 4 jam, <= 6 jam) -> LOW
        $shipment->current_eta = $expectedArrival->copy()->addHours(4);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(4, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Skenario 4: Tingkat MEDIUM (terlambat 8 jam, 6 < 8 <= 24 jam) -> MEDIUM
        $shipment->current_eta = $expectedArrival->copy()->addHours(8);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(8, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        // Skenario 5: Tingkat HIGH (terlambat 36 jam, > 24 jam) -> HIGH
        $shipment->current_eta = $expectedArrival->copy()->addHours(36);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(36, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
    }

    /**
     * Menguji konfigurasi ambang batas dinamis melalui config/cargotrace.php.
     */
    public function test_delay_severity_adapts_to_custom_config_thresholds(): void
    {
        $etaService = app(EtaService::class);
        $shipment = Shipment::first();
        $expected = Carbon::parse('2026-11-20 10:00:00');

        $shipment->expected_arrival = $expected;
        // Keterlambatan 4 jam
        $shipment->current_eta = $expected->copy()->addHours(4);

        // Default: low_max_hours = 6 -> 4 jam adalah LOW
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Ubah ambang batas konfigurasi secara dinamis: low_max_hours = 3, medium_max_hours = 12
        config([
            'cargotrace.delay_thresholds.low_max_hours' => 3,
            'cargotrace.delay_thresholds.medium_max_hours' => 12,
        ]);

        // Sekarang keterlambatan 4 jam melebihi batas (3) -> Dinilai ulang menjadi MEDIUM
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        // Keterlambatan 15 jam melebihi medium_max_hours (12) -> HIGH
        $shipment->current_eta = $expected->copy()->addHours(15);
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
    }

    /**
     * Menguji endpoint pembaruan manual ETA (PATCH /shipments/{shipment}/eta) oleh Operator.
     */
    public function test_operator_and_admin_can_update_shipment_eta(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::where('current_status', '!=', ShipmentStatus::DELIVERED)->first();

        $originalEta = $shipment->current_eta;
        $newEta = $shipment->expected_arrival->copy()->addHours(14); // Keterlambatan 14 jam -> MEDIUM

        $response = $this->actingAs($operator)->patch("/shipments/{$shipment->id}/eta", [
            'current_eta' => $newEta->format('Y-m-d H:i'),
            'reason' => 'Port vessel berthing delay due to maritime traffic.',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $response->assertSessionHas('success');

        $shipment->refresh();
        $this->assertEquals($newEta->format('Y-m-d H:i'), $shipment->current_eta->format('Y-m-d H:i'));
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(14, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        // Verifikasi log audit
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'action' => 'shipment.eta_updated',
            'user_id' => $operator->id,
        ]);
    }

    /**
     * Menguji Pelanggan tidak dapat memperbarui ETA (403 Terlarang).
     */
    public function test_customer_cannot_update_eta(): void
    {
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $shipment = Shipment::where('customer_id', $customer->id)->first();

        $response = $this->actingAs($customer)->patch("/shipments/{$shipment->id}/eta", [
            'current_eta' => now()->addDays(2)->format('Y-m-d H:i'),
            'reason' => 'Unauthorized customer attempt.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji larangan memperbarui ETA pada kargo yang sudah DELIVERED.
     */
    public function test_cannot_update_eta_on_delivered_shipment(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $deliveredShipment = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();

        $response = $this->actingAs($operator)->patch("/shipments/{$deliveredShipment->id}/eta", [
            'current_eta' => now()->addDays(2)->format('Y-m-d H:i'),
            'reason' => 'Attempting update on delivered consignment.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji penyesuaian otomatis ETA melalui titik pantau pelacakan dengan new_eta.
     */
    public function test_tracking_event_with_requested_eta_updates_shipment_delay(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->first();
        $location = Location::first();

        $checkpointTime = now()->addHours(2);
        $adjustedEta = $shipment->expected_arrival->copy()->addHours(8); // Keterlambatan 8 jam -> MEDIUM

        $response = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $location->id,
            'event_timestamp' => $checkpointTime->format('Y-m-d H:i'),
            'description' => 'Customs transit clearance with new ETA estimate.',
            'new_eta' => $adjustedEta->format('Y-m-d H:i'),
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();
        $this->assertEquals($adjustedEta->format('Y-m-d H:i'), $shipment->current_eta->format('Y-m-d H:i'));
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(8, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);
    }

    /**
     * Menguji penambahan waktu penyangga otomatis saat checkpoint melewati ETA saat ini tanpa new_eta eksplisit.
     */
    public function test_automatic_transit_buffer_applied_when_checkpoint_passes_current_eta(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $location = Location::first();

        // Buat kargo dengan ETA lebih awal dari checkpoint berikutnya
        $expectedArrival = now()->addHours(10);
        $shipment = Shipment::create([
            'tracking_number' => 'CT-BUFFER-TEST',
            'customer_id' => User::where('role', UserRole::CUSTOMER)->first()->id,
            'carrier_id' => Carrier::first()->id,
            'origin_location_id' => $location->id,
            'destination_location_id' => $location->id,
            'cargo_category' => 'Air Freight',
            'total_weight' => 50.00,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => $expectedArrival,
            'current_eta' => $expectedArrival->copy(),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Waktu checkpoint terjadi 2 jam SETELAH ETA saat ini
        $eventTime = $expectedArrival->copy()->addHours(2);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $location->id,
            'event_timestamp' => $eventTime->format('Y-m-d H:i'),
            'description' => 'Delayed flight checkpoint recorded past planned ETA.',
        ])->assertRedirect();

        $shipment->refresh();

        // Waktu penyangga otomatis adalah 12 jam setelah waktu peristiwa
        $bufferHours = config('cargotrace.default_transit_buffer_hours', 12);
        $expectedAdjustedEta = $eventTime->copy()->addHours($bufferHours);

        $this->assertEquals($expectedAdjustedEta->format('Y-m-d H:i'), $shipment->current_eta->format('Y-m-d H:i'));
        $this->assertTrue($shipment->is_delayed);
        $this->assertGreaterThan(0, $shipment->delay_hours);
    }

    /**
     * Menguji elemen antarmuka pada shipments/show:
     * - Panel Analisis ETA & Keterlambatan ditampilkan
     * - Penjelasan deterministik dirender
     * - Formulir Ubah ETA terlihat untuk Admin/Operator, disembunyikan untuk Customer dan kargo Delivered
     */
    public function test_ui_eta_panel_and_delay_analysis_rendering(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        // Kargo yang mengalami keterlambatan
        $delayedShipment = Shipment::where('is_delayed', true)->first();

        $resAdmin = $this->actingAs($admin)->get("/shipments/{$delayedShipment->id}");
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('ETA &amp; Delay Analysis', false);
        $resAdmin->assertSee('Deterministic transit schedule tracking', false);
        $resAdmin->assertSee('Delay Analysis:', false);
        $resAdmin->assertSee('Update Estimated Arrival (ETA)');

        // Pelanggan melihat panel analisis tetapi TIDAK melihat form pembaruan ETA
        $delayedShipment->customer_id = $customer->id;
        $delayedShipment->save();

        $resCust = $this->actingAs($customer)->get("/shipments/{$delayedShipment->id}");
        $resCust->assertStatus(200);
        $resCust->assertSee('ETA &amp; Delay Analysis', false);
        $resCust->assertDontSee('Update Estimated Arrival (ETA)');

        // Kargo yang sudah terkirim tidak menampilkan form pembaruan ETA
        $delivered = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();
        $resDelivered = $this->actingAs($admin)->get("/shipments/{$delivered->id}");
        $resDelivered->assertStatus(200);
        $resDelivered->assertDontSee('Update Estimated Arrival (ETA)');
    }

    /**
     * Menguji skenario kasus CT-2026-008:
     * Pengiriman BOOKED dengan expected_arrival terlewati (5 hari), current_eta tidak diperbarui,
     * harus terdeteksi terlambat berdasarkan waktu aktual, konsisten antara DB & halaman detail,
     * serta tidak mengirim notifikasi berulang.
     */
    public function test_ct_2026_008_booked_overdue_shipment_is_detected_and_synced_consistently(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 03:33:00'));

        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();
        $operator = User::where('role', UserRole::OPERATOR)->firstOrFail();
        $customer = User::where('role', UserRole::CUSTOMER)->firstOrFail();
        $carrier = Carrier::firstOrFail();
        $bangkok = Location::where('city', 'Bangkok')->firstOrFail();
        $kualaLumpur = Location::where('city', 'Kuala Lumpur')->firstOrFail();

        $expectedDeparture = Carbon::parse('2026-12-01 03:33:00');
        $expectedArrival = Carbon::parse('2026-12-02 03:33:00');

        // Simulasikan data tersimpan sebelumnya seperti saat dibuat pada 1 Desember 2026
        $shipment = Shipment::create([
            'tracking_number' => 'CT-2026-008',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $bangkok->id,
            'destination_location_id' => $kualaLumpur->id,
            'cargo_category' => 'General Cargo',
            'total_weight' => 250.00,
            'expected_departure' => $expectedDeparture,
            'expected_arrival' => $expectedArrival,
            'current_eta' => $expectedArrival->copy(),
            'current_status' => ShipmentStatus::BOOKED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Catat insiden Weather Delay (High Severity, Open) sebagai fitur terpisah
        app(\App\Services\ExceptionService::class)->createException($shipment, [
            'exception_type' => \App\Enums\ExceptionType::WEATHER_DELAY,
            'severity' => DelaySeverity::HIGH,
            'description' => 'Severe weather disruption along cross-border route.',
        ], $operator);

        // Buka halaman detail pengiriman pada 7 Desember 2026 03:33 (tepat 5 hari = 120 jam melewati jadwal)
        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));
        $response->assertStatus(200);

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(120, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
        $this->assertEquals($expectedArrival->format('Y-m-d H:i'), $shipment->current_eta->format('Y-m-d H:i'));

        // Pastikan tampilan halaman detail konsisten dengan database
        $response->assertSee('+120h (High Severity)');
        $response->assertSee('Delayed Schedule');
        $response->assertSee('+120 hour(s) variance');
        $response->assertSee('HIGH');
        $response->assertDontSee('Tepat Waktu / Optimal');
        $response->assertDontSee('On Schedule / Optimal');
        $response->assertDontSee('Within planned schedule');

        // Notifikasi keterlambatan dikirim 1 kali per penerima (bukan berulang saat refresh/waktu berjalan)
        $initialNotifCount = \App\Models\Notification::where('shipment_id', $shipment->id)
            ->where('title', 'like', 'Delay Advisory: CT-2026-008%')
            ->count();
        $this->assertGreaterThan(0, $initialNotifCount);

        // Refresh ulang beberapa menit kemudian dan 2 jam kemudian -> delay_hours bertambah, notifikasi TIDAK bertambah
        $this->actingAs($admin)->get(route('shipments.show', $shipment))->assertStatus(200);

        $this->travel(2)->hours();
        $responseLater = $this->actingAs($admin)->get(route('shipments.show', $shipment));
        $responseLater->assertStatus(200);

        $shipment->refresh();
        $this->assertEquals(122, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
        $responseLater->assertSee('+122h (High Severity)');

        $afterNotifCount = \App\Models\Notification::where('shipment_id', $shipment->id)
            ->where('title', 'like', 'Delay Advisory: CT-2026-008%')
            ->count();
        $this->assertEquals($initialNotifCount, $afterNotifCount);
    }

    /**
     * Menguji threshold keterlambatan waktu aktual (LOW, MEDIUM, HIGH),
     * pengiriman tepat waktu, pengiriman DELIVERED, serta command penjadwalan.
     */
    public function test_actual_time_delay_thresholds_delivered_guard_and_sync_command(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 12:00:00'));

        $etaService = app(EtaService::class);
        $customer = User::where('role', UserRole::CUSTOMER)->firstOrFail();
        $carrier = Carrier::firstOrFail();
        $origin = Location::where('city', 'Bangkok')->firstOrFail();
        $dest = Location::where('city', 'Kuala Lumpur')->firstOrFail();

        $makeShipment = function (string $tracking, Carbon $expectedArrival, ShipmentStatus $status) use ($customer, $carrier, $origin, $dest): Shipment {
            return Shipment::create([
                'tracking_number' => $tracking,
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $dest->id,
                'cargo_category' => 'General Cargo',
                'total_weight' => 100.00,
                'expected_departure' => $expectedArrival->copy()->subDay(),
                'expected_arrival' => $expectedArrival,
                'current_eta' => $expectedArrival->copy(),
                'current_status' => $status,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => DelaySeverity::NONE,
            ]);
        };

        // 1. Terlambat 3 jam -> LOW
        $lowShipment = $makeShipment('CT-TEST-LOW', Carbon::now()->subHours(3), ShipmentStatus::BOOKED);
        $etaService->evaluateDelay($lowShipment);
        $this->assertTrue($lowShipment->is_delayed);
        $this->assertEquals(3, $lowShipment->delay_hours);
        $this->assertEquals(DelaySeverity::LOW, $lowShipment->delay_severity);

        // 2. Terlambat 12 jam -> MEDIUM
        $medShipment = $makeShipment('CT-TEST-MED', Carbon::now()->subHours(12), ShipmentStatus::IN_TRANSIT);
        $etaService->evaluateDelay($medShipment);
        $this->assertTrue($medShipment->is_delayed);
        $this->assertEquals(12, $medShipment->delay_hours);
        $this->assertEquals(DelaySeverity::MEDIUM, $medShipment->delay_severity);

        // 3. Belum melewati jadwal -> tetap tepat waktu (NONE)
        $onTimeShipment = $makeShipment('CT-TEST-ONTIME', Carbon::now()->addHours(10), ShipmentStatus::BOOKED);
        $etaService->evaluateDelay($onTimeShipment);
        $this->assertFalse($onTimeShipment->is_delayed);
        $this->assertEquals(0, $onTimeShipment->delay_hours);
        $this->assertEquals(DelaySeverity::NONE, $onTimeShipment->delay_severity);

        // 4. Sudah DELIVERED meski expected_arrival terlewati -> tidak salah diklasifikasikan terlambat
        $deliveredShipment = $makeShipment('CT-TEST-DELIV', Carbon::now()->subDays(5), ShipmentStatus::DELIVERED);
        $etaService->evaluateDelay($deliveredShipment);
        $this->assertFalse($deliveredShipment->is_delayed);
        $this->assertEquals(0, $deliveredShipment->delay_hours);
        $this->assertEquals(DelaySeverity::NONE, $deliveredShipment->delay_severity);

        // 5. Command artisan cargotrace:sync-delays memperbarui database untuk yang overdue
        $this->artisan('cargotrace:sync-delays')->assertExitCode(0);

        $lowShipment->refresh();
        $medShipment->refresh();
        $onTimeShipment->refresh();
        $deliveredShipment->refresh();

        $this->assertTrue($lowShipment->is_delayed);
        $this->assertEquals(DelaySeverity::LOW, $lowShipment->delay_severity);
        $this->assertTrue($medShipment->is_delayed);
        $this->assertEquals(DelaySeverity::MEDIUM, $medShipment->delay_severity);
        $this->assertFalse($onTimeShipment->is_delayed);
        $this->assertFalse($deliveredShipment->is_delayed);
    }
}
