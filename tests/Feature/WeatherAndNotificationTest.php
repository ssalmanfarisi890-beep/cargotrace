<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\NotificationService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherAndNotificationTest extends TestCase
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

        Cache::flush();
    }

    /**
     * Skenario 1: API cuaca berhasil mengambil & memformat data (serta caching bekerja).
     */
    public function test_weather_api_fetches_and_formats_data_with_caching(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'latitude' => -6.21,
                'longitude' => 106.85,
                'current' => [
                    'time' => '2026-11-17T04:00',
                    'interval' => 900,
                    'temperature_2m' => 29.4,
                    'wind_speed_10m' => 14.2,
                    'weather_code' => 0,
                ],
            ], 200),
        ]);

        $weatherService = app(WeatherService::class);

        // Panggilan pertama: memanggil API eksternal
        $data1 = $weatherService->getWeatherForCoordinates(-6.2088, 106.8456, 'Jakarta Port');

        $this->assertEquals('success', $data1['status']);
        $this->assertTrue($data1['is_available']);
        $this->assertEquals(29.4, $data1['temperature']);
        $this->assertEquals('°C', $data1['temperature_unit']);
        $this->assertEquals(14.2, $data1['wind_speed']);
        $this->assertEquals('km/h', $data1['wind_speed_unit']);
        $this->assertEquals(0, $data1['weather_code']);
        $this->assertEquals('Cerah (Clear Sky)', $data1['condition']);
        $this->assertFalse($data1['is_adverse']);
        $this->assertNull($data1['adverse_warning']);
        $this->assertStringContainsString('Open-Meteo.com', $data1['attribution']);

        // Panggilan kedua: disajikan dari cache tanpa request HTTP baru
        $data2 = $weatherService->getWeatherForCoordinates(-6.2088, 106.8456, 'Jakarta Port');
        $this->assertEquals($data1['temperature'], $data2['temperature']);

        Http::assertSentCount(1);
    }

    /**
     * Skenario 2: API cuaca gagal / timeout (500 / ConnectionException) ditangani aman tanpa merusak halaman detail shipment.
     */
    public function test_weather_api_failure_handled_safely_without_500(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => function () {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $weatherService = app(WeatherService::class);
        $data = $weatherService->getWeatherForCoordinates(-6.2088, 106.8456, 'Jakarta Port');

        $this->assertEquals('error', $data['status']);
        $this->assertFalse($data['is_available']);
        $this->assertStringContainsString('offline atau mengalami timeout', $data['message']);

        // Permintaan web harus mengembalikan HTTP 200 dengan pesan fallback tampil rapi
        $admin = User::where('role', UserRole::ADMIN)->first();
        $shipment = Shipment::first();

        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));

        $response->assertStatus(200);
        $response->assertSee('Current Location Weather');
        $response->assertSee('Informasi Cuaca Transit Tidak Tersedia');
        $response->assertSee('Open-Meteo.com');
    }

    /**
     * Skenario 3: Koordinat kosong atau out-of-bounds ditangani aman tanpa memanggil API.
     */
    public function test_empty_or_invalid_coordinates_handled_without_calling_api(): void
    {
        Http::fake();

        $weatherService = app(WeatherService::class);

        // Koordinat bernilai null (kosong)
        $resNull = $weatherService->getWeatherForCoordinates(null, null, 'Unmapped Hub');
        $this->assertEquals('unavailable', $resNull['status']);
        $this->assertFalse($resNull['is_available']);

        // Koordinat di luar batas (lat > 90, lng > 180)
        $resOutOfBounds = $weatherService->getWeatherForCoordinates(120.0, 250.0, 'Invalid GPS');
        $this->assertEquals('unavailable', $resOutOfBounds['status']);
        $this->assertFalse($resOutOfBounds['is_available']);

        // Pastikan bahwa Http::fake mencatat 0 permintaan request
        Http::assertNothingSent();
    }

    /**
     * Skenario 4: Notifikasi dibuat saat status shipment berubah.
     */
    public function test_notification_created_when_shipment_status_changes(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $carrier = Carrier::first();
        $origin = Location::where('city', 'Jakarta')->first();
        $dest = Location::where('city', 'Surabaya')->first();

        // Buat kargo dengan status CREATED
        $shipment = Shipment::create([
            'tracking_number' => 'CT-2026-NOTIF-STATUS',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_category' => 'Electronics',
            'total_weight' => 200.0,
            'expected_departure' => Carbon::now()->addDay(),
            'expected_arrival' => Carbon::now()->addDays(2),
            'current_eta' => Carbon::now()->addDays(2),
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        $trackingService = app(TrackingService::class);

        // Transisi status CREATED -> BOOKED
        $trackingService->addEvent($shipment, [
            'status' => ShipmentStatus::BOOKED,
            'location_id' => $origin->id,
            'description' => 'Cargo space confirmed and booked.',
            'event_timestamp' => Carbon::now(),
        ], $operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'title' => "Shipment Status: {$shipment->tracking_number} is now Booked",
        ]);
    }

    /**
     * Skenario 5: Notifikasi dibuat saat exception dibuat & diselesaikan.
     */
    public function test_notification_created_when_exception_logged_and_resolved(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $shipment = Shipment::where('customer_id', $customer->id)->firstOrFail();

        $exceptionService = app(ExceptionService::class);

        // 1. Catat sebuah kendala kargo
        $exception = $exceptionService->createException($shipment, [
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'severity' => DelaySeverity::HIGH,
            'description' => 'Tropical cyclone warning in transit corridor.',
        ], $operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'title' => "Cargo Exception Logged: {$shipment->tracking_number}",
        ]);

        // 2. Selesaikan penanganan kendala kargo
        $exceptionService->updateStatus($exception, ExceptionStatus::INVESTIGATING, 'Contacting alternative port.', $operator);
        $exceptionService->updateStatus($exception, ExceptionStatus::RESOLVED, 'Clear passage secured.', $operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'title' => "Cargo Exception Resolved: {$shipment->tracking_number}",
        ]);
    }

    /**
     * Skenario 6: Notifikasi dibuat saat shipment mengalami keterlambatan (EtaService).
     */
    public function test_notification_created_when_delay_detected_via_eta_service(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $carrier = Carrier::first();
        $origin = Location::where('city', 'Jakarta')->first();
        $dest = Location::where('city', 'Surabaya')->first();

        $expArr = Carbon::now()->addDays(2);

        $shipment = Shipment::create([
            'tracking_number' => 'CT-2026-NOTIF-DELAY',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_category' => 'Automotive',
            'total_weight' => 500.0,
            'expected_departure' => Carbon::now()->subDay(),
            'expected_arrival' => $expArr,
            'current_eta' => $expArr,
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        $etaService = app(EtaService::class);

        // Perbarui ETA menjadi 10 jam melewati jadwal (memicu keterlambatan MEDIUM)
        $newEta = $expArr->copy()->addHours(10);
        $etaService->updateEta($shipment, $newEta, 'Vessel mechanical inspection', $operator);

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'title' => "Delay Advisory: {$shipment->tracking_number} ({$shipment->delay_severity->label()})",
        ]);
    }

    /**
     * Skenario 7: Customer hanya dapat melihat notifikasi miliknya sendiri (dan 403 jika PATCH notifikasi user lain).
     */
    public function test_customer_isolation_on_notifications(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $customer2 = User::where('email', 'customer2@globaltech.com')->firstOrFail();

        $notif1 = Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => null,
            'title' => 'Secret Customer 1 Alert',
            'message' => 'Details only for Customer 1.',
            'is_read' => false,
        ]);

        $notif2 = Notification::create([
            'user_id' => $customer2->id,
            'shipment_id' => null,
            'title' => 'Confidential Customer 2 Alert',
            'message' => 'Details only for Customer 2.',
            'is_read' => false,
        ]);

        // Pelanggan 1 melihat daftar notifikasinya
        $response = $this->actingAs($customer1)->get(route('notifications.index'));
        $response->assertStatus(200);
        $response->assertSee('Secret Customer 1 Alert');
        $response->assertDontSee('Confidential Customer 2 Alert');

        // Pelanggan 1 mencoba menandai notifikasi Pelanggan 2 sebagai dibaca -> 403 Terlarang
        $patchResponse = $this->actingAs($customer1)->patch(route('notifications.read', $notif2));
        $patchResponse->assertStatus(403);
    }

    /**
     * Skenario 8: User dapat menandai satu notifikasi dan semua notifikasi sebagai dibaca.
     */
    public function test_user_can_mark_single_and_all_notifications_as_read(): void
    {
        $customer = User::where('email', 'customer1@majujaya.com')->firstOrFail();

        $notifA = Notification::create([
            'user_id' => $customer->id,
            'shipment_id' => null,
            'title' => 'Notification Alpha',
            'message' => 'Alpha message.',
            'is_read' => false,
        ]);

        $notifB = Notification::create([
            'user_id' => $customer->id,
            'shipment_id' => null,
            'title' => 'Notification Beta',
            'message' => 'Beta message.',
            'is_read' => false,
        ]);

        // 1. Tandai satu notifikasi sebagai telah dibaca
        $resSingle = $this->actingAs($customer)->patch(route('notifications.read', $notifA));
        $resSingle->assertRedirect();

        $this->assertTrue($notifA->fresh()->is_read);
        $this->assertFalse($notifB->fresh()->is_read);

        // 2. Tandai semua notifikasi sebagai telah dibaca
        $resAll = $this->actingAs($customer)->patch(route('notifications.read-all'));
        $resAll->assertRedirect();

        $this->assertTrue($notifB->fresh()->is_read);
        $this->assertEquals(0, Notification::where('user_id', $customer->id)->where('is_read', false)->count());
    }

    /**
     * Skenario 9: Tidak terjadi duplikasi notifikasi untuk kejadian yang sama.
     */
    public function test_duplicate_notifications_are_prevented_by_service(): void
    {
        $customer = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $notifService = app(NotificationService::class);

        // Panggilan pertama: membuat notifikasi baru
        $first = $notifService->notify($customer->id, 'Urgent Shipment Delay', 'Delay notice body.', 1);
        $this->assertNotNull($first);

        // Panggilan kedua dengan payload identik dalam 5 menit: mengembalikan null (pencegahan duplikasi)
        $second = $notifService->notify($customer->id, 'Urgent Shipment Delay', 'Delay notice body.', 1);
        $this->assertNull($second);

        $count = Notification::where('user_id', $customer->id)
            ->where('title', 'Urgent Shipment Delay')
            ->count();

        $this->assertEquals(1, $count);
    }
}
