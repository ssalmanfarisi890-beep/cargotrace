<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RestApiTest extends TestCase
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
     * Menguji POST /api/register membuat user dengan peran CUSTOMER dan menerbitkan token Bearer.
     */
    public function test_api_register_creates_customer_and_issues_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'API Customer Test',
            'email' => 'api.customer@test.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role' => 'ADMIN', // Upaya manipulasi peran: harus diabaikan dan dipaksa menjadi CUSTOMER
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role' => ['value', 'label']],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'api.customer@test.com',
            'role' => UserRole::CUSTOMER->value,
        ]);
    }

    /**
     * Menguji POST /api/login mengautentikasi pengguna dan mengembalikan token Sanctum.
     */
    public function test_api_login_authenticates_and_issues_token(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin@cargotrace.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role'],
            ]);
    }

    /**
     * Menguji POST /api/login menolak kredensial yang salah dengan status 422.
     */
    public function test_api_login_rejects_invalid_credentials(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin@cargotrace.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Menguji akses tanpa autentikasi ke endpoint API terproteksi mengembalikan 401.
     */
    public function test_api_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/user');
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    /**
     * Menguji POST /api/logout mencabut token yang sedang aktif.
     */
    public function test_api_logout_revokes_token(): void
    {
        $user = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successfully logged out.']);
    }

    /**
     * Menguji Isolasi Data Pelanggan pada endpoint GET /api/shipments dan GET /api/shipments/{id}.
     */
    public function test_api_customer_shipments_are_strictly_isolated(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $token1 = $customer1->createToken('test_token')->plainTextToken;

        // Pelanggan 1 memiliki CT-2026-001, Pelanggan 2 memiliki CT-2026-003
        $shipment3 = Shipment::where('tracking_number', 'CT-2026-003')->firstOrFail();

        // 1. Daftar kargo: hanya boleh mengembalikan kargo milik Pelanggan 1
        $listResponse = $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson('/api/shipments');

        $listResponse->assertStatus(200);
        $trackingNumbers = collect($listResponse->json('data'))->pluck('tracking_number');

        $this->assertTrue($trackingNumbers->contains('CT-2026-001'));
        $this->assertFalse($trackingNumbers->contains('CT-2026-003'));

        // 2. Akses langsung ID kargo Pelanggan 2 -> 403 Terlarang (Forbidden)
        $detailResponse = $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson("/api/shipments/{$shipment3->id}");

        $detailResponse->assertStatus(403);
    }

    /**
     * Menguji Operator dapat membuat pengiriman dengan kalkulasi berat dan nomor resi otomatis, Customer ditolak.
     */
    public function test_api_operator_can_create_shipment_and_customer_is_denied(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->firstOrFail();
        $customer = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $carrier = Carrier::firstOrFail();
        $origin = Location::where('city', 'Jakarta')->firstOrFail();
        $dest = Location::where('city', 'Surabaya')->firstOrFail();

        $tokenOperator = $operator->createToken('operator_token')->plainTextToken;
        $tokenCustomer = $customer->createToken('customer_token')->plainTextToken;

        $payload = [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_category' => 'Medical Equipment',
            'expected_departure' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'expected_arrival' => Carbon::now()->addDays(3)->format('Y-m-d H:i'),
            'items' => [
                [
                    'item_name' => 'Ventilator Units',
                    'quantity' => 10,
                    'weight' => 15.5,
                ],
                [
                    'item_name' => 'Oxygen Regulators',
                    'quantity' => 50,
                    'weight' => 2.0,
                ],
            ],
        ];

        // 1. Upaya oleh Customer -> 403 Forbidden
        Sanctum::actingAs($customer);
        $customerAttempt = $this->postJson('/api/shipments', $payload);
        $customerAttempt->assertStatus(403);

        // 2. Upaya oleh Operator -> 201 Created
        Sanctum::actingAs($operator);
        $operatorResponse = $this->postJson('/api/shipments', $payload);

        $operatorResponse->assertStatus(201)
            ->assertJsonPath('data.cargo_category', 'Medical Equipment');

        $this->assertEquals(255.0, (float) $operatorResponse->json('data.total_weight'));

        $trackingNumber = $operatorResponse->json('data.tracking_number');
        $this->assertStringStartsWith('CT-', $trackingNumber);
    }

    /**
     * Menguji endpoint peristiwa pelacakan dan otorisasi hak akses.
     */
    public function test_api_tracking_events_listing_and_creation(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $operator = User::where('role', UserRole::OPERATOR)->firstOrFail();
        $shipment1 = Shipment::where('tracking_number', 'CT-2026-001')->firstOrFail();

        // Pelanggan dapat melihat titik pantau pelacakan kargo miliknya
        Sanctum::actingAs($customer1);
        $listResponse = $this->getJson("/api/shipments/{$shipment1->id}/tracking");
        $listResponse->assertStatus(200);
        $this->assertNotEmpty($listResponse->json('data'));

        // Pelanggan tidak dapat membuat titik pantau pelacakan -> 403 Forbidden
        $custCreate = $this->postJson("/api/shipments/{$shipment1->id}/tracking", [
            'status' => 'DELIVERED',
            'description' => 'Unauthorized checkpoint attempt.',
            'event_timestamp' => Carbon::now()->format('Y-m-d H:i'),
        ]);
        $custCreate->assertStatus(403);
    }

    /**
     * Menguji Data Master Ekspedisi & Lokasi: Pembuatan hanya diizinkan untuk Admin.
     */
    public function test_api_carriers_and_locations_admin_only_creation(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();
        $operator = User::where('role', UserRole::OPERATOR)->firstOrFail();

        // 1. GET ekspedisi diizinkan untuk semua pengguna terautentikasi
        Sanctum::actingAs($operator);
        $getCarriers = $this->getJson('/api/carriers');
        $getCarriers->assertStatus(200);

        // 2. Upaya Operator menambah ekspedisi -> 403 Forbidden
        $opPostCarrier = $this->postJson('/api/carriers', [
            'name' => 'Fast Cargo',
            'code' => 'FCX',
            'type' => 'AIR',
        ]);
        $opPostCarrier->assertStatus(403);

        // 3. Admin menambah ekspedisi -> 201 Created
        Sanctum::actingAs($admin);
        $adminPostCarrier = $this->postJson('/api/carriers', [
            'name' => 'Fast Cargo',
            'code' => 'FCX',
            'type' => 'AIR',
            'description' => 'Air cargo provider',
            'is_active' => true,
        ]);
        $adminPostCarrier->assertStatus(201)
            ->assertJsonPath('data.code', 'FCX');

        // 4. Upaya Operator menambah lokasi -> 403 Forbidden
        Sanctum::actingAs($operator);
        $opPostLoc = $this->postJson('/api/locations', [
            'name' => 'Depok Logistics Hub',
            'city' => 'Depok',
            'country' => 'Indonesia',
            'latitude' => -6.4025,
            'longitude' => 106.7942,
        ]);
        $opPostLoc->assertStatus(403);

        // 5. Admin menambah lokasi -> 201 Created
        Sanctum::actingAs($admin);
        $adminPostLoc = $this->postJson('/api/locations', [
            'name' => 'Depok Logistics Hub',
            'city' => 'Depok',
            'country' => 'Indonesia',
            'latitude' => -6.4025,
            'longitude' => 106.7942,
        ]);
        $adminPostLoc->assertStatus(201)
            ->assertJsonPath('data.city', 'Depok');
    }

    /**
     * Menguji daftar, pencatatan, dan penyelesaian kendala kargo melalui API.
     */
    public function test_api_exceptions_lifecycle_and_authorization(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->firstOrFail();
        $customer = User::where('email', 'customer1@majujaya.com')->firstOrFail();
        $shipment = Shipment::where('customer_id', $customer->id)->firstOrFail();

        // 1. Pelanggan dapat melihat daftar kendala untuk kargo miliknya
        Sanctum::actingAs($customer);
        $listResponse = $this->getJson("/api/shipments/{$shipment->id}/exceptions");
        $listResponse->assertStatus(200);

        // 2. Pelanggan tidak dapat mencatat kendala kargo -> 403 Forbidden
        $custCreate = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'DAMAGED',
            'severity' => 'MEDIUM',
            'description' => 'Customer self reporting damaged goods.',
        ]);
        $custCreate->assertStatus(403);

        // 3. Operator mencatat kendala kargo -> 201 Created
        Sanctum::actingAs($operator);
        $opCreate = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'DAMAGED',
            'severity' => 'MEDIUM',
            'description' => 'Container external seal broken during transit inspection.',
        ]);
        $opCreate->assertStatus(201)
            ->assertJsonPath('data.status.value', 'OPEN');

        $exceptionId = $opCreate->json('data.id');

        // 4. Operator menyelesaikan kendala kargo -> 200 OK
        $opResolve = $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => 'RESOLVED',
            'notes' => 'New security seal applied after full inventory check confirmed intact.',
        ]);
        $opResolve->assertStatus(200)
            ->assertJsonPath('data.status.value', 'RESOLVED');
    }
}
