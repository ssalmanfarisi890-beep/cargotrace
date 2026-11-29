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
     * Test full Multi-City tracking lifecycle:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT (Jakarta) -> IN_TRANSIT (Singapore) -> IN_TRANSIT (Tokyo) -> DELIVERED (Tokyo).
     */
    public function test_multicity_tracking_lifecycle_success(): void
    {
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $customer = User::where('role', UserRole::CUSTOMER)->first();
        $carrier = Carrier::first();
        $locJakarta = Location::where('city', 'Jakarta')->first();
        $locSingapore = Location::where('city', 'Singapore')->first();
        $locTokyo = Location::where('city', 'Tokyo')->first();

        // 1. Create a fresh shipment in CREATED status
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
        $this->assertCount(1, $shipment->trackingEvents); // initial CREATED checkpoint

        // 2. CREATED -> BOOKED (Jakarta Hub)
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

        // 3. BOOKED -> PICKED_UP (Jakarta Hub)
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

        // 4. PICKED_UP -> IN_TRANSIT (Jakarta Departure Hub)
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

        // 5. IN_TRANSIT -> IN_TRANSIT (Multi-City transit checkpoint: Singapore Hub)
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

        // 6. IN_TRANSIT -> IN_TRANSIT (Multi-City transit checkpoint: Tokyo Arrival Hub)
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

        // 7. IN_TRANSIT -> DELIVERED (Final delivery at Tokyo destination)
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

        // Assert all checkpoints exist and are preserved with coordinates
        $events = $shipment->trackingEvents()->orderBy('event_timestamp', 'asc')->get();
        $this->assertCount(7, $events);

        // Check specific event coordinates match Location records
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

        // Check audit logs were created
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
     * Test invalid status transitions are rejected:
     * - CREATED -> DELIVERED (skipping BOOKED/PICKED_UP/IN_TRANSIT)
     * - IN_TRANSIT -> PICKED_UP (moving backwards)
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

        // Attempt CREATED -> DELIVERED (invalid transition)
        $resInvalid1 = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::DELIVERED->value,
            'location_id' => $location->id,
            'event_timestamp' => now()->addHour()->format('Y-m-d H:i'),
            'description' => 'Skipping all lifecycle steps directly to delivered.',
        ]);

        $resInvalid1->assertSessionHasErrors('status');
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::CREATED, $shipment->current_status);

        // Move legitimately to BOOKED -> PICKED_UP -> IN_TRANSIT
        $shipment->current_status = ShipmentStatus::IN_TRANSIT;
        $shipment->save();

        // Attempt IN_TRANSIT -> PICKED_UP (backwards transition)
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
     * Test adding tracking events to DELIVERED shipment is blocked with 403 / validation.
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
     * Test chronological timestamp validation:
     * Event timestamp cannot be earlier than the most recent logged checkpoint.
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

        // Add a checkpoint at +2 hours
        $checkpointTime = now()->addHours(2);
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking-events", [
            'status' => ShipmentStatus::BOOKED->value,
            'location_id' => $location->id,
            'event_timestamp' => $checkpointTime->format('Y-m-d H:i'),
            'description' => 'Valid booked checkpoint.',
        ])->assertRedirect();

        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::BOOKED, $shipment->current_status);

        // Attempt to add next checkpoint at +1 hour (earlier in time than previous checkpoint!)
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
     * Test authorization: Customer cannot post tracking events (must be 403).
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
     * Test Customer cannot view another customer's shipment (403).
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
     * Test operator cannot edit tracking event remarks (admin only).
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
     * Test Admin can update event description without altering timeline, and audit log is recorded.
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
     * Test Tracking Number Search for Customer Data Isolation:
     * - Customer searching their own tracking number: redirected to shipments.show
     * - Customer searching another customer's tracking number: returns friendly not found error
     */
    public function test_tracking_number_search_for_customer_isolation(): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->take(2)->get();
        $customer1 = $customers[0];
        $customer2 = $customers[1];

        $shipment1 = Shipment::where('customer_id', $customer1->id)->first();
        $shipment2 = Shipment::where('customer_id', $customer2->id)->first();

        // Customer 1 searches their own tracking number -> Success
        $res1 = $this->actingAs($customer1)->get("/track?tracking_number={$shipment1->tracking_number}");
        $res1->assertRedirect(route('shipments.show', $shipment1));

        // Customer 1 searches Customer 2's tracking number -> Not found error (no 403 or info leak)
        $res2 = $this->actingAs($customer1)->get("/track?tracking_number={$shipment2->tracking_number}");
        $res2->assertSessionHas('error');
    }

    /**
     * Test Tracking Number Search for Admin and Operator:
     * - Admin and Operator can find any customer's shipment.
     * - Non-existent tracking number returns error.
     */
    public function test_tracking_number_search_for_admin_and_operator(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->first();
        $operator = User::where('role', UserRole::OPERATOR)->first();
        $shipment = Shipment::first();

        // Admin finds consignment
        $resAdmin = $this->actingAs($admin)->get("/track?tracking_number={$shipment->tracking_number}");
        $resAdmin->assertRedirect(route('shipments.show', $shipment));

        // Operator finds consignment
        $resOperator = $this->actingAs($operator)->get("/track?tracking_number={$shipment->tracking_number}");
        $resOperator->assertRedirect(route('shipments.show', $shipment));

        // Unknown tracking number
        $resUnknown = $this->actingAs($admin)->get("/track?tracking_number=CT-9999-999");
        $resUnknown->assertSessionHas('error');
    }

    /**
     * Test UI elements on shipments.show:
     * - Admin and Operator see Add Tracking Checkpoint form when status is not DELIVERED.
     * - Customer does NOT see the form (read-only timeline).
     * - When shipment is DELIVERED, Admin/Operator do NOT see the form.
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

        // 1. Admin sees form
        $resAdmin = $this->actingAs($admin)->get("/shipments/{$activeShipment->id}");
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('Record New Tracking Checkpoint');
        $resAdmin->assertSee('Multi-City Tracking Timeline');

        // 2. Operator sees form
        $resOperator = $this->actingAs($operator)->get("/shipments/{$activeShipment->id}");
        $resOperator->assertStatus(200);
        $resOperator->assertSee('Record New Tracking Checkpoint');

        // 3. Customer sees read-only timeline, NO add form
        $resCustomer = $this->actingAs($customer)->get("/shipments/{$activeShipment->id}");
        $resCustomer->assertStatus(200);
        $resCustomer->assertSee('Multi-City Tracking Timeline');
        $resCustomer->assertDontSee('Record New Tracking Checkpoint');

        // 4. Delivered shipment: No add form for Admin either
        $deliveredShipment = Shipment::where('current_status', ShipmentStatus::DELIVERED)->first();
        $resDelivered = $this->actingAs($admin)->get("/shipments/{$deliveredShipment->id}");
        $resDelivered->assertStatus(200);
        $resDelivered->assertDontSee('Record New Tracking Checkpoint');
        $resDelivered->assertSee('Consignment Delivered');
    }
}
