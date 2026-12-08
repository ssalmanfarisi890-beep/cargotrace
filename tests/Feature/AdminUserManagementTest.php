<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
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
            'name' => 'Budi Handoko',
            'email' => 'operator@test.com',
            'role' => UserRole::OPERATOR,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Client A',
            'email' => 'customer@test.com',
            'role' => UserRole::CUSTOMER,
        ]);
    }

    public function test_admin_can_view_user_management_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna');
        $response->assertSee('System Admin');
        $response->assertSee('Budi Handoko');
        $response->assertSee('Client A');
    }

    public function test_non_admins_cannot_access_user_management(): void
    {
        // Akses Operator ditolak (403)
        $this->actingAs($this->operator)
            ->get(route('admin.users.index'))
            ->assertStatus(403);

        // Akses Customer ditolak (403)
        $this->actingAs($this->customer)
            ->get(route('admin.users.index'))
            ->assertStatus(403);
    }

    public function test_admin_can_render_create_user_screen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Akun Pengguna Baru');
    }

    public function test_admin_can_store_new_user_with_hashed_password(): void
    {
        $payload = [
            'name' => 'New Staff Operator',
            'email' => 'newstaff@cargotrace.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => UserRole::OPERATOR->value,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), $payload);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'New Staff Operator',
            'email' => 'newstaff@cargotrace.com',
            'role' => UserRole::OPERATOR->value,
        ]);

        $createdUser = User::where('email', 'newstaff@cargotrace.com')->first();
        $this->assertTrue(Hash::check('password123', $createdUser->password));

        // Log audit tercatat
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'auditable_type' => User::class,
            'auditable_id' => $createdUser->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_store_user_validates_required_fields_and_unique_email(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => '',
            'email' => 'admin@test.com', // Menggunakan email yang sudah terdaftar
            'password' => 'short',
            'password_confirmation' => 'mismatch',
            'role' => 'INVALID_ROLE',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password', 'role']);
    }

    public function test_admin_can_view_user_details(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->customer));

        $response->assertStatus(200);
        $response->assertSee('Client A');
        $response->assertSee('customer@test.com');
    }

    public function test_admin_can_render_edit_user_screen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $this->customer));

        $response->assertStatus(200);
        $response->assertSee('Perbarui Informasi Pengguna');
    }

    public function test_admin_can_update_user_role_and_info(): void
    {
        $targetUser = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@test.com',
            'role' => UserRole::CUSTOMER,
        ]);

        $payload = [
            'name' => 'Updated Name',
            'email' => 'updated@test.com',
            'role' => UserRole::OPERATOR->value,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $targetUser), $payload);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $targetUser->refresh();
        $this->assertEquals('Updated Name', $targetUser->name);
        $this->assertEquals('updated@test.com', $targetUser->email);
        $this->assertEquals(UserRole::OPERATOR, $targetUser->role);
        $this->assertTrue(Hash::check('newpassword123', $targetUser->password));

        // Log audit tercatat
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.role_updated',
            'auditable_id' => $targetUser->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_cannot_demote_last_admin_in_system(): void
    {
        // $this->admin adalah satu-satunya admin di sistem
        $this->assertEquals(1, User::where('role', UserRole::ADMIN)->count());

        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'System Admin',
            'email' => 'admin@test.com',
            'role' => UserRole::CUSTOMER->value, // Percobaan penurunan peran admin
        ]);

        $response->assertSessionHas('error');
        $this->admin->refresh();
        $this->assertEquals(UserRole::ADMIN, $this->admin->role);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_cannot_delete_last_admin(): void
    {
        $secondAdmin = User::factory()->create(['role' => UserRole::ADMIN]);

        // Penghapusan admin kedua diperbolehkan
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $secondAdmin));
        $this->assertDatabaseMissing('users', ['id' => $secondAdmin->id]);

        // Upaya menghapus $this->admin (admin terakhir) dicegah
        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin));
        $response->assertSessionHas('error');
    }

    public function test_safe_delete_prevents_deleting_user_with_shipments(): void
    {
        $carrier = Carrier::create([
            'name' => 'Safe Carrier',
            'code' => 'SC1',
            'type' => 'Ocean',
            'is_active' => true,
        ]);
        $loc1 = Location::create([
            'name' => 'Origin Hub',
            'city' => 'Jakarta',
            'country' => 'ID',
            'latitude' => -6.2,
            'longitude' => 106.8,
        ]);
        $loc2 = Location::create([
            'name' => 'Dest Hub',
            'city' => 'Surabaya',
            'country' => 'ID',
            'latitude' => -7.2,
            'longitude' => 112.7,
        ]);

        Shipment::create([
            'tracking_number' => 'CT-SAFE-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'cargo_category' => 'General',
            'total_weight' => 50,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'current_eta' => now()->addDays(2),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => \App\Enums\DelaySeverity::NONE,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->customer));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->customer->id]);
    }

    public function test_admin_can_delete_user_without_shipments(): void
    {
        $userToDelete = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $userToDelete));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);

        // Log audit tercatat
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deleted',
            'auditable_id' => $userToDelete->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_user_management_search_and_role_filter(): void
    {
        // Pencarian berdasarkan nama
        $res = $this->actingAs($this->admin)->get(route('admin.users.index', ['search' => 'Budi Handoko']));
        $res->assertSee('Budi Handoko');
        $res->assertDontSee('Client A');

        // Filter berdasarkan peran (role)
        $resRole = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'CUSTOMER']));
        $resRole->assertSee('Client A');
        $resRole->assertDontSee('Budi Handoko');
    }
}
