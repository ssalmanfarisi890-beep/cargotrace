<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Inisialisasi data awal (seeding)
        $this->seed([
            UserSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            ShipmentSeeder::class,
        ]);
    }

    /**
     * Menguji pengalihan rute utama (root URL) secara tepat.
     */
    public function test_root_redirects_to_login_when_guest(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    public function test_root_redirects_to_user_dashboard_when_authenticated(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->first();
        $response = $this->actingAs($admin)->get('/');
        $response->assertRedirect('/admin/dashboard');

        $operator = User::where('email', 'operator@cargotrace.com')->first();
        $response = $this->actingAs($operator)->get('/');
        $response->assertRedirect('/operator/dashboard');

        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $response = $this->actingAs($customer)->get('/');
        $response->assertRedirect('/customer/dashboard');
    }

    /**
     * Menguji halaman login dapat diakses dengan benar.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Sign In to CargoTrace');
        $response->assertSee('admin@cargotrace.com');
    }

    /**
     * Menguji autentikasi login dan pengalihan dasbor sesuai peran.
     */
    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@cargotrace.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_operator_can_login_and_is_redirected_to_operator_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'operator@cargotrace.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/operator/dashboard');
    }

    public function test_customer_can_login_and_is_redirected_to_customer_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'customer1@majujaya.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/customer/dashboard');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@cargotrace.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Menguji pendaftaran akun pelanggan baru.
     */
    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Customer Registration');
    }

    public function test_new_customer_can_register_and_is_assigned_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'PT Mandiri Express Logistik',
            'email' => 'mandiri@express.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'ADMIN', // Simulasi manipulasi request untuk menyuntikkan peran ADMIN
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/customer/dashboard');

        $user = User::where('email', 'mandiri@express.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::CUSTOMER, $user->role);
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isAdmin());
    }

    /**
     * Menguji proses logout pengguna.
     */
    public function test_user_can_logout(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->first();

        $response = $this->actingAs($admin)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Menguji RoleMiddleware mencegah akses lintas peran tanpa hak (mengembalikan 403).
     */
    public function test_guests_cannot_access_protected_dashboards(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/operator/dashboard')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
    }

    public function test_customer_cannot_access_admin_dashboard_returns_403(): void
    {
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $response = $this->actingAs($customer)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_operator_dashboard_returns_403(): void
    {
        $customer = User::where('email', 'customer1@majujaya.com')->first();
        $response = $this->actingAs($customer)->get('/operator/dashboard');
        $response->assertStatus(403);
    }

    public function test_operator_cannot_access_admin_dashboard_returns_403(): void
    {
        $operator = User::where('email', 'operator@cargotrace.com')->first();
        $response = $this->actingAs($operator)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_admin_cannot_access_customer_dashboard_returns_403(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->first();
        $response = $this->actingAs($admin)->get('/customer/dashboard');
        $response->assertStatus(403);
    }

    /**
     * Menguji Isolasi Data Pelanggan dan ShipmentPolicy.
     */
    public function test_customer_can_view_own_shipment(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();
        $shipment1 = Shipment::where('tracking_number', 'CT-2026-001')->first();

        $this->assertSame($customer1->id, $shipment1->customer_id);

        $response = $this->actingAs($customer1)->get("/customer/shipments/{$shipment1->id}");
        $response->assertStatus(200);
        $response->assertSee('CT-2026-001');
        $response->assertSee('UltraBook Pro 14" OLED');
    }

    public function test_customer_cannot_view_another_customers_shipment_returns_403(): void
    {
        // Pelanggan 1 memiliki resi CT-2026-001, CT-2026-002, CT-2026-005
        // Pelanggan 2 memiliki resi CT-2026-003, CT-2026-004, CT-2026-006
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();
        $customer2Shipment = Shipment::where('tracking_number', 'CT-2026-003')->first();

        $this->assertNotSame($customer1->id, $customer2Shipment->customer_id);

        // Pelanggan 1 mencoba mengakses kargo Pelanggan 2 melalui URL
        $response = $this->actingAs($customer1)->get("/customer/shipments/{$customer2Shipment->id}");
        $response->assertStatus(403);
    }

    public function test_customer2_cannot_view_customer1_shipment_returns_403(): void
    {
        $customer2 = User::where('email', 'customer2@globaltech.com')->first();
        $customer1Shipment = Shipment::where('tracking_number', 'CT-2026-001')->first();

        $this->assertNotSame($customer2->id, $customer1Shipment->customer_id);

        // Pelanggan 2 mencoba mengakses kargo Pelanggan 1 melalui URL
        $response = $this->actingAs($customer2)->get("/customer/shipments/{$customer1Shipment->id}");
        $response->assertStatus(403);
    }

    public function test_customer_dashboard_only_lists_own_shipments(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();

        $response = $this->actingAs($customer1)->get('/customer/dashboard');
        $response->assertStatus(200);

        // Kargo milik Pelanggan 1 harus dapat dilihat
        $response->assertSee('CT-2026-001');
        $response->assertSee('CT-2026-002');
        $response->assertSee('CT-2026-005');

        // Kargo milik Pelanggan 2 TIDAK BOLEH tampil di tampilan Pelanggan 1
        $response->assertDontSee('CT-2026-003');
        $response->assertDontSee('CT-2026-004');
        $response->assertDontSee('CT-2026-006');
    }
}
