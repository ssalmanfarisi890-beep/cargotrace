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
     * Test deterministic delay calculation for all severity tiers: NONE, LOW, MEDIUM, HIGH, and partial hours.
     */
    public function test_deterministic_delay_evaluation_tiers(): void
    {
        $etaService = app(EtaService::class);
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $location = Location::first();

        $expectedArrival = Carbon::parse('2026-11-20 12:00:00');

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

        // Scenario 1: On-time (current_eta <= expected_arrival) -> NONE
        $shipment->current_eta = $expectedArrival->copy()->subHours(2);
        $etaService->evaluateDelay($shipment);
        $this->assertFalse($shipment->is_delayed);
        $this->assertEquals(0, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::NONE, $shipment->delay_severity);

        // Scenario 2: Partial hour delay (15 minutes past arrival) -> Ceil to 1 hour, LOW
        $shipment->current_eta = $expectedArrival->copy()->addMinutes(15);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(1, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Scenario 3: LOW tier (4 hours delay, <= 6h) -> LOW
        $shipment->current_eta = $expectedArrival->copy()->addHours(4);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(4, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Scenario 4: MEDIUM tier (8 hours delay, 6 < 8 <= 24h) -> MEDIUM
        $shipment->current_eta = $expectedArrival->copy()->addHours(8);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(8, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        // Scenario 5: HIGH tier (36 hours delay, > 24h) -> HIGH
        $shipment->current_eta = $expectedArrival->copy()->addHours(36);
        $etaService->evaluateDelay($shipment);
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(36, $shipment->delay_hours);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
    }

    /**
     * Test dynamic threshold configuration via config/cargotrace.php.
     */
    public function test_delay_severity_adapts_to_custom_config_thresholds(): void
    {
        $etaService = app(EtaService::class);
        $shipment = Shipment::first();
        $expected = Carbon::parse('2026-11-20 10:00:00');

        $shipment->expected_arrival = $expected;
        // 4 hours delay
        $shipment->current_eta = $expected->copy()->addHours(4);

        // Default: low_max_hours = 6 -> 4h is LOW
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::LOW, $shipment->delay_severity);

        // Change config threshold dynamically: low_max_hours = 3, medium_max_hours = 12
        config([
            'cargotrace.delay_thresholds.low_max_hours' => 3,
            'cargotrace.delay_thresholds.medium_max_hours' => 12,
        ]);

        // Now 4h delay exceeds low_max_hours (3) -> Re-evaluated as MEDIUM
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);

        // A delay of 15 hours exceeds medium_max_hours (12) -> HIGH
        $shipment->current_eta = $expected->copy()->addHours(15);
        $etaService->evaluateDelay($shipment);
        $this->assertEquals(DelaySeverity::HIGH, $shipment->delay_severity);
    }

    /**
     * Test manual ETA update endpoint (PATCH /shipments/{shipment}/eta) by Operator.
     */
    public function test_operator_and_admin_can_update_shipment_eta(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::where('current_status', '!=', ShipmentStatus::DELIVERED)->first();

        $originalEta = $shipment->current_eta;
        $newEta = $shipment->expected_arrival->copy()->addHours(14); // 14 hours delay -> MEDIUM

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

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'action' => 'shipment.eta_updated',
            'user_id' => $operator->id,
        ]);
    }

    /**
     * Test Customer cannot update ETA (403 Forbidden).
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
     * Test cannot update ETA on a DELIVERED shipment (403 or ValidationException).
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
     * Test automatic ETA adjustment via tracking event with new_eta.
     */
    public function test_tracking_event_with_requested_eta_updates_shipment_delay(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->first();
        $location = Location::first();

        $checkpointTime = now()->addHours(2);
        $adjustedEta = $shipment->expected_arrival->copy()->addHours(8); // 8h delay -> MEDIUM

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
     * Test automatic buffer advancement when checkpoint passes current ETA without explicit new_eta.
     */
    public function test_automatic_transit_buffer_applied_when_checkpoint_passes_current_eta(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $location = Location::first();

        // Create shipment with ETA earlier than upcoming checkpoint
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

        // Checkpoint timestamp occurs 2 hours AFTER current ETA
        $eventTime = $expectedArrival->copy()->addHours(2);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'location_id' => $location->id,
            'event_timestamp' => $eventTime->format('Y-m-d H:i'),
            'description' => 'Delayed flight checkpoint recorded past planned ETA.',
        ])->assertRedirect();

        $shipment->refresh();

        // Automatic buffer is 12 hours past event_timestamp
        $bufferHours = config('cargotrace.default_transit_buffer_hours', 12);
        $expectedAdjustedEta = $eventTime->copy()->addHours($bufferHours);

        $this->assertEquals($expectedAdjustedEta->format('Y-m-d H:i'), $shipment->current_eta->format('Y-m-d H:i'));
        $this->assertTrue($shipment->is_delayed);
        $this->assertGreaterThan(0, $shipment->delay_hours);
    }

    /**
     * Test UI elements on shipments/show:
     * - Panel ETA & Delay Analysis is visible
     * - Deterministic explanation is rendered
     * - Form Update ETA is visible to Admin/Operator, hidden for Customer and Delivered shipments
     */
    public function test_ui_eta_panel_and_delay_analysis_rendering(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();

        // Shipment with delay
        $delayedShipment = Shipment::where('is_delayed', true)->first();

        $resAdmin = $this->actingAs($admin)->get("/shipments/{$delayedShipment->id}");
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('ETA &amp; Delay Analysis', false);
        $resAdmin->assertSee('Deterministic transit schedule tracking', false);
        $resAdmin->assertSee('Delay Analysis:', false);
        $resAdmin->assertSee('Update Estimated Arrival (ETA)');

        // Customer viewing own shipment sees analysis panel but NOT update ETA form
        $delayedShipment->customer_id = $customer->id;
        $delayedShipment->save();

        $resCust = $this->actingAs($customer)->get("/shipments/{$delayedShipment->id}");
        $resCust->assertStatus(200);
        $resCust->assertSee('ETA &amp; Delay Analysis', false);
        $resCust->assertDontSee('Update Estimated Arrival (ETA)');

        // Delivered shipment does not show update ETA form
        $delivered = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();
        $resDelivered = $this->actingAs($admin)->get("/shipments/{$delivered->id}");
        $resDelivered->assertStatus(200);
        $resDelivered->assertDontSee('Update Estimated Arrival (ETA)');
    }
}
