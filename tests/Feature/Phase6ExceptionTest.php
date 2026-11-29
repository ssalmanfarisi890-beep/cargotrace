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
     * Test ExceptionStatus lifecycle allowedTransitions and canTransitionTo rules.
     */
    public function test_exception_status_lifecycle_rules(): void
    {
        // OPEN can transition to INVESTIGATING and RESOLVED
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::OPEN));

        // INVESTIGATING can transition to RESOLVED only
        $this->assertTrue(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::INVESTIGATING));

        // RESOLVED is terminal (no transitions allowed)
        $this->assertEmpty(ExceptionStatus::RESOLVED->allowedTransitions());
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::RESOLVED));
    }

    /**
     * Test admin and operator can access exception index with search and filters, while customer is denied (403).
     */
    public function test_exception_index_authorization_and_filtering(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        // Customer is forbidden (403)
        $response = $this->actingAs($customer)->get(route('exceptions.index'));
        $response->assertStatus(403);

        // Operator can access index
        $response = $this->actingAs($operator)->get(route('exceptions.index'));
        $response->assertStatus(200);
        $response->assertSee('Cargo Exceptions Registry');

        // Admin can access and filter by status
        $response = $this->actingAs($admin)->get(route('exceptions.index', [
            'status' => ExceptionStatus::OPEN->value,
        ]));
        $response->assertStatus(200);

        // Filter by tracking number
        $seededException = ShipmentException::first();
        $trackingNumber = $seededException->shipment->tracking_number;

        $response = $this->actingAs($admin)->get(route('exceptions.index', [
            'search' => $trackingNumber,
        ]));
        $response->assertStatus(200);
        $response->assertSee($trackingNumber);
    }

    /**
     * Test exception creation via service: sets OPEN status, logs audit, and does NOT alter current_eta.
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

        // Verify current_eta was NOT altered
        $shipment->refresh();
        $this->assertEquals($originalEta, $shipment->current_eta?->toDateTimeString());

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exception.created',
            'auditable_type' => ShipmentException::class,
            'auditable_id' => $exception->id,
            'user_id' => $operator->id,
        ]);
    }

    /**
     * Test controller store endpoint: Operator can create exception, Customer is blocked (403).
     */
    public function test_store_exception_controller_authorization_and_validation(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $shipment = Shipment::first();

        // Customer cannot create exception
        $response = $this->actingAs($customer)->post(route('shipments.exceptions.store', $shipment), [
            'exception_type' => ExceptionType::CUSTOMS_HOLD->value,
            'severity' => DelaySeverity::HIGH->value,
            'description' => 'Unauthorized customer attempt',
        ]);
        $response->assertStatus(403);

        // Operator creates exception successfully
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
     * Test full lifecycle transitions: OPEN -> INVESTIGATING -> RESOLVED.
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

        // Transition 1: OPEN -> INVESTIGATING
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

        // Transition 2: INVESTIGATING -> RESOLVED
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

        // Verify audit logs for both status updates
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
     * Test that invalid lifecycle transitions throw ValidationException.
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

        // Resolve directly (allowed: OPEN -> RESOLVED)
        $service->updateStatus($exception, ExceptionStatus::RESOLVED, 'Repacked and inspected.', $operator);
        $this->assertEquals(ExceptionStatus::RESOLVED, $exception->status);

        // Attempt invalid: RESOLVED -> OPEN
        $this->expectException(ValidationException::class);
        $service->updateStatus($exception, ExceptionStatus::OPEN, 'Reopening issue', $operator);
    }

    /**
     * Test policy blocks updating an already RESOLVED exception.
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
     * Test customer access isolation on exception show view.
     * Customer can view own exception; Customer cannot view another customer's exception.
     */
    public function test_customer_isolation_on_exception_details(): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->get();
        $customer1 = $customers[0];
        $customer2 = $customers[1];

        // Find or create exception belonging to customer 1's shipment
        $shipment1 = Shipment::where('customer_id', $customer1->id)->first();
        $exception1 = ShipmentException::create([
            'shipment_id' => $shipment1->id,
            'exception_type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => DelaySeverity::MEDIUM,
            'description' => 'Random container security check.',
            'status' => ExceptionStatus::OPEN,
            'created_by' => $customer1->id,
        ]);

        // Customer 1 can view own exception
        $response = $this->actingAs($customer1)->get(route('exceptions.show', $exception1));
        $response->assertStatus(200);
        $response->assertSee('Random container security check.');
        // Customer should NOT see the status update form
        $response->assertDontSee('Update Exception Lifecycle');

        // Customer 2 cannot view customer 1's exception (403)
        $response = $this->actingAs($customer2)->get(route('exceptions.show', $exception1));
        $response->assertStatus(403);
    }

    /**
     * Test UI integration: Shipment details renders exceptions table and report form for staff, read-only for customer.
     */
    public function test_shipment_details_renders_exceptions_and_authorizes_report_form(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::with('customer')->first();
        $customer = $shipment->customer;

        // Create an exception on this shipment
        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'severity' => DelaySeverity::HIGH,
            'description' => 'Tropical cyclone warning disrupts routing.',
            'status' => ExceptionStatus::INVESTIGATING,
            'created_by' => $operator->id,
        ]);

        // Operator sees the exception and the Log Exception form
        $response = $this->actingAs($operator)->get(route('shipments.show', $shipment));
        $response->assertStatus(200);
        $response->assertSee('Tropical cyclone warning disrupts routing.');
        $response->assertSee('Log Cargo Exception');

        // Customer sees the exception but does NOT see the Log Exception form
        $response = $this->actingAs($customer)->get(route('customer.shipments.show', $shipment));
        $response->assertStatus(200);
        $response->assertSee('Tropical cyclone warning disrupts routing.');
        $response->assertDontSee('Log Cargo Exception');
    }

    /**
     * Test dashboards accurately display open exceptions count.
     */
    public function test_dashboard_displays_open_exceptions_count(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();

        // Admin dashboard
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Open Exceptions');

        // Operator dashboard
        $response = $this->actingAs($operator)->get(route('operator.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Open Exceptions');
    }
}
