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

        // Seed initial data
        $this->seed([
            UserSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            ShipmentSeeder::class,
        ]);
    }

    /**
     * Test root URL redirects appropriately.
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
     * Test login view is accessible.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Sign In to CargoTrace');
        $response->assertSee('admin@cargotrace.com');
    }

    /**
     * Test login authentication and redirect per role.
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
     * Test customer registration.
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
            'role' => 'ADMIN', // Attacker trying to inject ADMIN role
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
     * Test logout.
     */
    public function test_user_can_logout(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->first();

        $response = $this->actingAs($admin)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Test RoleMiddleware prevents unauthorized cross-role access (returns 403).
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
     * Test Customer Data Isolation and ShipmentPolicy.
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
        // Customer 1 owns CT-2026-001, CT-2026-002, CT-2026-005
        // Customer 2 owns CT-2026-003, CT-2026-004, CT-2026-006
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();
        $customer2Shipment = Shipment::where('tracking_number', 'CT-2026-003')->first();

        $this->assertNotSame($customer1->id, $customer2Shipment->customer_id);

        // Customer 1 tries to access Customer 2's shipment via URL
        $response = $this->actingAs($customer1)->get("/customer/shipments/{$customer2Shipment->id}");
        $response->assertStatus(403);
    }

    public function test_customer2_cannot_view_customer1_shipment_returns_403(): void
    {
        $customer2 = User::where('email', 'customer2@globaltech.com')->first();
        $customer1Shipment = Shipment::where('tracking_number', 'CT-2026-001')->first();

        $this->assertNotSame($customer2->id, $customer1Shipment->customer_id);

        // Customer 2 tries to access Customer 1's shipment via URL
        $response = $this->actingAs($customer2)->get("/customer/shipments/{$customer1Shipment->id}");
        $response->assertStatus(403);
    }

    public function test_customer_dashboard_only_lists_own_shipments(): void
    {
        $customer1 = User::where('email', 'customer1@majujaya.com')->first();

        $response = $this->actingAs($customer1)->get('/customer/dashboard');
        $response->assertStatus(200);

        // Customer 1 shipments must be visible
        $response->assertSee('CT-2026-001');
        $response->assertSee('CT-2026-002');
        $response->assertSee('CT-2026-005');

        // Customer 2 shipments must NOT be in customer 1's view
        $response->assertDontSee('CT-2026-003');
        $response->assertDontSee('CT-2026-004');
        $response->assertDontSee('CT-2026-006');
    }
}
