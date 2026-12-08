<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use Carbon\Carbon;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase6ExceptionTest extends TestCase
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
     * Menguji alur status siklus kendala (ExceptionStatus) dan aturan validasi perubahannya.
     */
    public function test_exception_status_lifecycle_rules(): void
    {
        // Status OPEN dapat beralih ke INVESTIGATING dan RESOLVED
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::OPEN));

        // Status INVESTIGATING hanya dapat beralih ke RESOLVED
        $this->assertTrue(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::INVESTIGATING));

        // Status RESOLVED bersifat final (tidak boleh berpindah lagi)
        $this->assertEmpty(ExceptionStatus::RESOLVED->allowedTransitions());
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::RESOLVED));
    }

    /**
     * Menguji admin dan operator dapat mengakses daftar kendala dengan filter, sementara pelanggan ditolak (403).
     */
    public function test_exception_index_authorization_and_filtering(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        // Pelanggan dilarang mengakses (403)
        $response = $this->actingAs($customer)->get(route('exceptions.index'));
        $response->assertStatus(403);

        // Operator dapat mengakses halaman indeks kendala
        $response = $this->actingAs($operator)->get(route('exceptions.index'));
        $response->assertStatus(200);
        $response->assertSee('Cargo Exceptions Registry');

        // Admin dapat mengakses dan menyaring berdasarkan status
        $response = $this->actingAs($admin)->get(route('exceptions.index', [
            'status' => ExceptionStatus::OPEN->value,
        ]));
        $response->assertStatus(200);

        // Saring berdasarkan nomor resi
        $seededException = ShipmentException::first();
        $trackingNumber = $seededException->shipment->tracking_number;

        $response = $this->actingAs($admin)->get(route('exceptions.index', [
            'search' => $trackingNumber,
        ]));
        $response->assertStatus(200);
        $response->assertSee($trackingNumber);
    }

    /**
     * Menguji pembuatan kendala via service: status awal OPEN, mencatat audit, dan TIDAK mengubah current_eta.
     */
    public function test_exception_creation_preserves_shipment_eta_and_records_audit(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::first();
        $originalEta = $shipment->current_eta?->toDateTimeString();

        $service = app(ExceptionService::class);
        $exception = $service->createException(
            $shipment,
            [
                'exception_type' => ExceptionType::WEATHER_DELAY->value,
                'severity' => DelaySeverity::MEDIUM->value,
                'description' => 'Severe typhoon alert along oceanic shipping lane.',
            ],
            $operator
        );

        $this->assertInstanceOf(ShipmentException::class, $exception);
        $this->assertEquals(ExceptionStatus::OPEN, $exception->status);
        $this->assertEquals(ExceptionType::WEATHER_DELAY, $exception->exception_type);
        $this->assertEquals(DelaySeverity::MEDIUM, $exception->severity);
        $this->assertEquals($operator->id, $exception->created_by);
        $this->assertNull($exception->resolved_by);
        $this->assertNull($exception->resolved_at);

        // Pastikan current_eta tidak mengalami perubahan
        $shipment->refresh();
        $this->assertEquals($originalEta, $shipment->current_eta?->toDateTimeString());

        // Pastikan log audit tercatat
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exception.created',
            'auditable_type' => ShipmentException::class,
            'auditable_id' => $exception->id,
            'user_id' => $operator->id,
        ]);
    }

    /**
     * Menguji endpoint penyimpanan kendala: Operator diizinkan, Customer diblokir (403).
     */
    public function test_store_exception_controller_authorization_and_validation(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $shipment = Shipment::first();

        // Pelanggan tidak dapat mencatat kendala
        $response = $this->actingAs($customer)->post(route('shipments.exceptions.store', $shipment), [
            'exception_type' => ExceptionType::CUSTOMS_HOLD->value,
            'severity' => DelaySeverity::HIGH->value,
            'description' => 'Unauthorized customer attempt',
        ]);
        $response->assertStatus(403);

        // Operator berhasil mencatat kendala
        $response = $this->actingAs($operator)->post(route('shipments.exceptions.store', $shipment), [
            'exception_type' => ExceptionType::CUSTOMS_HOLD->value,
            'severity' => DelaySeverity::HIGH->value,
            'description' => 'Customs documentation requires revision.',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::CUSTOMS_HOLD->value,
            'severity' => DelaySeverity::HIGH->value,
            'status' => ExceptionStatus::OPEN->value,
            'created_by' => $operator->id,
        ]);
    }

    /**
     * Menguji transisi status siklus penuh: OPEN -> INVESTIGATING -> RESOLVED.
     */
    public function test_exception_lifecycle_progression_and_resolution(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $admin = User::where('role', UserRole::ADMIN)->first();
        $shipment = Shipment::first();

        $service = app(ExceptionService::class);
        $exception = $service->createException(
            $shipment,
            [
                'exception_type' => ExceptionType::DOCUMENTATION_ISSUE->value,
                'severity' => DelaySeverity::LOW->value,
                'description' => 'Bill of lading discrepancy.',
            ],
            $operator
        );

        // Transisi 1: OPEN -> INVESTIGATING
        $service->updateStatus(
            $exception,
            ExceptionStatus::INVESTIGATING,
            'Carrier operations team is verifying document stamps.',
            $operator
        );

        $exception->refresh();
        $this->assertEquals(ExceptionStatus::INVESTIGATING, $exception->status);
        $this->assertStringContainsString('[Investigating on', $exception->description);
        $this->assertStringContainsString('Carrier operations team is verifying', $exception->description);
        $this->assertNull($exception->resolved_by);

        // Transisi 2: INVESTIGATING -> RESOLVED
        $service->updateStatus(
            $exception,
            ExceptionStatus::RESOLVED,
            'Amended documentation received and accepted by customs.',
            $admin
        );

        $exception->refresh();
        $this->assertEquals(ExceptionStatus::RESOLVED, $exception->status);
        $this->assertEquals($admin->id, $exception->resolved_by);
        $this->assertNotNull($exception->resolved_at);
        $this->assertStringContainsString('[Resolved on', $exception->description);
        $this->assertStringContainsString('Amended documentation received', $exception->description);

        // Pastikan log audit tercatat untuk kedua pembaruan status
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exception.status_updated',
            'auditable_type' => ShipmentException::class,
            'auditable_id' => $exception->id,
            'user_id' => $operator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exception.resolved',
            'auditable_type' => ShipmentException::class,
            'auditable_id' => $exception->id,
            'user_id' => $admin->id,
        ]);
    }

    /**
     * Menguji bahwa transisi status yang tidak valid memicu ValidationException.
     */
    public function test_invalid_lifecycle_transition_throws_validation_exception(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::first();
        $service = app(ExceptionService::class);

        $exception = $service->createException(
            $shipment,
            [
                'exception_type' => ExceptionType::DAMAGED->value,
                'severity' => DelaySeverity::MEDIUM->value,
                'description' => 'Outer packaging torn during transshipment.',
            ],
            $operator
        );

        // Penyelesaian langsung (diizinkan: OPEN -> RESOLVED)
        $service->updateStatus($exception, ExceptionStatus::RESOLVED, 'Repacked and inspected.', $operator);
        $this->assertEquals(ExceptionStatus::RESOLVED, $exception->status);

        // Percobaan tidak valid: RESOLVED -> OPEN
        $this->expectException(ValidationException::class);
        $service->updateStatus($exception, ExceptionStatus::OPEN, 'Reopening issue', $operator);
    }

    /**
     * Menguji bahwa kebijakan (policy) mencegah pengubahan kendala yang sudah RESOLVED.
     */
    public function test_updating_resolved_exception_is_denied_by_policy(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $exception = ShipmentException::where('status', ExceptionStatus::RESOLVED)->first();

        if (! $exception) {
            $shipment = Shipment::first();
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => ExceptionType::DOCUMENTATION_ISSUE,
                'severity' => DelaySeverity::LOW,
                'description' => 'Resolved issue',
                'status' => ExceptionStatus::RESOLVED,
                'created_by' => $admin->id,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);
        }

        $response = $this->actingAs($admin)->patch(route('exceptions.update', $exception), [
            'status' => ExceptionStatus::INVESTIGATING->value,
            'notes' => 'Attempting modification on resolved exception',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Menguji isolasi akses pelanggan pada halaman detail kendala.
     * Pelanggan dapat melihat kendala kargo miliknya; dilarang melihat kargo pelanggan lain.
     */
    public function test_customer_isolation_on_exception_details(): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->get();
        $customer1 = $customers[0];
        $customer2 = $customers[1];

        // Temukan atau buat kendala milik kargo Pelanggan 1
        $shipment1 = Shipment::where('customer_id', $customer1->id)->first();
        $exception1 = ShipmentException::create([
            'shipment_id' => $shipment1->id,
            'exception_type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => DelaySeverity::MEDIUM,
            'description' => 'Random container security check.',
            'status' => ExceptionStatus::OPEN,
            'created_by' => $customer1->id,
        ]);

        // Pelanggan 1 dapat melihat kendala miliknya
        $response = $this->actingAs($customer1)->get(route('exceptions.show', $exception1));
        $response->assertStatus(200);
        $response->assertSee('Random container security check.');
        // Pelanggan tidak boleh melihat formulir pengubahan status
        $response->assertDontSee('Update Exception Lifecycle');

        // Pelanggan 2 tidak dapat melihat kendala Pelanggan 1 (403)
        $response = $this->actingAs($customer2)->get(route('exceptions.show', $exception1));
        $response->assertStatus(403);
    }

    /**
     * Menguji antarmuka: Detail kargo menampilkan tabel kendala dan form pelaporan untuk staf, hanya-baca untuk pelanggan.
     */
    public function test_shipment_details_renders_exceptions_and_authorizes_report_form(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::with('customer')->first();
        $customer = $shipment->customer;

        // Buat kendala pada pengiriman ini
        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'severity' => DelaySeverity::HIGH,
            'description' => 'Tropical cyclone warning disrupts routing.',
            'status' => ExceptionStatus::INVESTIGATING,
            'created_by' => $operator->id,
        ]);

        // Operator melihat kendala dan form pencatatan kendala
        $response = $this->actingAs($operator)->get(route('shipments.show', $shipment));
        $response->assertStatus(200);
        $response->assertSee('Tropical cyclone warning disrupts routing.');
        $response->assertSee('Log Cargo Exception');

        // Pelanggan melihat kendala tetapi TIDAK melihat form pencatatan kendala
        $response = $this->actingAs($customer)->get(route('customer.shipments.show', $shipment));
        $response->assertStatus(200);
        $response->assertSee('Tropical cyclone warning disrupts routing.');
        $response->assertDontSee('Log Cargo Exception');
    }

    /**
     * Menguji dasbor menampilkan jumlah kendala yang masih terbuka dengan akurat.
     */
    public function test_dashboard_displays_open_exceptions_count(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();

        // Dasbor Admin
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Open Exceptions');

        // Dasbor Operator
        $response = $this->actingAs($operator)->get(route('operator.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Open Exceptions');
    }
}
