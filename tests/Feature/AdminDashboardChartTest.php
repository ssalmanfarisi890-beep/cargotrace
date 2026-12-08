<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'System Admin',
            'email' => 'admin@test.com',
            'role' => UserRole::ADMIN,
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Dispatcher',
            'email' => 'operator@test.com',
            'role' => UserRole::OPERATOR,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Client A',
            'email' => 'customer@test.com',
            'role' => UserRole::CUSTOMER,
        ]);
    }

    public function test_admin_can_access_dashboard_with_actual_chart_data(): void
    {
        $carrier = Carrier::create([
            'name' => 'Chart Carrier Express',
            'code' => 'CCE',
            'type' => 'Air',
            'is_active' => true,
        ]);
        $loc1 = Location::create([
            'name' => 'Airport Jakarta',
            'city' => 'Jakarta',
            'country' => 'ID',
            'latitude' => -6.1,
            'longitude' => 106.7,
        ]);
        $loc2 = Location::create([
            'name' => 'Airport Singapore',
            'city' => 'Singapore',
            'country' => 'SG',
            'latitude' => 1.3,
            'longitude' => 103.9,
        ]);

        // Buat data pengiriman berstatus terkirim (delivered)
        Shipment::create([
            'tracking_number' => 'CT-CHART-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'cargo_category' => 'Air Express',
            'total_weight' => 25.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(1),
            'current_eta' => now()->addDays(1),
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => DelaySeverity::NONE,
        ]);

        // Buat data pengiriman berstatus dalam perjalanan (in-transit)
        Shipment::create([
            'tracking_number' => 'CT-CHART-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'cargo_category' => 'General',
            'total_weight' => 50.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'current_eta' => now()->addDays(3),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 24,
            'delay_severity' => DelaySeverity::MEDIUM,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Visualisasi & Analisis Grafik Kargo', false);
        $response->assertSee('statusChartCanvas');
        $response->assertSee('activityChartCanvas');
        $response->assertSee('operationalChartCanvas');

        // Periksa variabel data yang dikirim ke view
        $response->assertViewHas('statusChart');
        $response->assertViewHas('activityChart');
        $response->assertViewHas('operationalChart');

        $statusChart = $response->viewData('statusChart');
        $this->assertEquals(1, $statusChart['data'][3]); // Jumlah status IN_TRANSIT = 1
        $this->assertEquals(1, $statusChart['data'][4]); // Jumlah status DELIVERED = 1

        $operationalChart = $response->viewData('operationalChart');
        $this->assertEquals(1, $operationalChart['data'][0]); // Terkirim = 1
        $this->assertEquals(1, $operationalChart['data'][1]); // Dalam Perjalanan = 1
        $this->assertEquals(1, $operationalChart['data'][2]); // Kendala / Delayed = 1
    }

    public function test_non_admins_cannot_access_admin_dashboard(): void
    {
        $this->actingAs($this->operator)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_dashboard_renders_clean_empty_state_when_no_shipments_exist(): void
    {
        // Kondisi tidak ada pengiriman di database
        $this->assertEquals(0, Shipment::count());

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Belum ada data pengiriman di database untuk dianalisis grafiknya.');
        $response->assertDontSee('id="statusChartCanvas"');
    }
}
