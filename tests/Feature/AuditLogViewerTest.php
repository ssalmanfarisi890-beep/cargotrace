<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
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

    public function test_admin_can_view_audit_logs_index(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'shipment.created',
            'auditable_type' => Shipment::class,
            'auditable_id' => 101,
            'new_values' => ['tracking_number' => 'CT-999'],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Aktivitas Sistem');
        $response->assertSee('shipment.created');
        $response->assertSee('System Admin');
    }

    public function test_non_admins_cannot_access_audit_logs(): void
    {
        // Akses Operator ditolak (403)
        $this->actingAs($this->operator)
            ->get(route('admin.audit-logs.index'))
            ->assertStatus(403);

        // Akses Customer ditolak (403)
        $this->actingAs($this->customer)
            ->get(route('admin.audit-logs.index'))
            ->assertStatus(403);
    }

    public function test_audit_logs_filter_by_user_and_module(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'carrier.created',
            'auditable_type' => Carrier::class,
            'auditable_id' => 1,
            'new_values' => ['name' => 'Carrier A'],
        ]);

        AuditLog::create([
            'user_id' => $this->operator->id,
            'action' => 'shipment.updated',
            'auditable_type' => Shipment::class,
            'auditable_id' => 2,
            'new_values' => ['current_status' => 'IN_TRANSIT'],
        ]);

        // Filter berdasarkan pengguna admin
        $resUser = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['user_id' => $this->admin->id]));
        $resUser->assertSee('carrier.created');
        $resUser->assertDontSee('shipment.updated');

        // Filter berdasarkan modul kargo (shipment)
        $resModule = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['action_module' => 'shipment']));
        $resModule->assertSee('shipment.updated');
        $resModule->assertDontSee('carrier.created');
    }

    public function test_admin_can_view_single_audit_log_details(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'carrier.created',
            'auditable_type' => Carrier::class,
            'auditable_id' => 55,
            'old_values' => ['name' => 'Old Carrier'],
            'new_values' => ['name' => 'Fast Express', 'code' => 'FEX'],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.show', $log));

        $response->assertStatus(200);
        $response->assertSee('Rincian Aktivitas Audit');
        $response->assertSee('carrier.created');
        $response->assertSee('Old Carrier');
        $response->assertSee('Fast Express');
    }

    public function test_audit_log_viewer_is_strictly_read_only_and_has_no_write_endpoints(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'action' => 'test.action',
            'auditable_type' => Carrier::class,
            'auditable_id' => 1,
        ]);

        // Rute DELETE tidak tersedia -> 405 atau 404
        $responseDelete = $this->actingAs($this->admin)->delete("/admin/audit-logs/{$log->id}");
        $this->assertTrue(in_array($responseDelete->status(), [404, 405]));

        // Rute PUT/PATCH tidak tersedia -> 405 atau 404
        $responsePut = $this->actingAs($this->admin)->put("/admin/audit-logs/{$log->id}", ['action' => 'tampered']);
        $this->assertTrue(in_array($responsePut->status(), [404, 405]));

        // Rute POST tidak tersedia -> 405 atau 404
        $responsePost = $this->actingAs($this->admin)->post("/admin/audit-logs", ['action' => 'injected']);
        $this->assertTrue(in_array($responsePost->status(), [404, 405]));
    }
}
