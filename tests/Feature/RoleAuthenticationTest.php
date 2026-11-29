<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_two_roles_exist_in_database(): void
    {
        $admin = User::where('role', 'Administrator')->first();
        $operator = User::where('role', 'Operator')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($operator);
        $this->assertEquals('admin@stockroom.id', $admin->email);
        $this->assertEquals('operator@stockroom.id', $operator->email);
    }

    public function test_admin_can_login_successfully(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@stockroom.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user.role', 'Administrator');
    }

    public function test_operator_can_login_successfully(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'operator@stockroom.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user.role', 'Operator');
    }

    public function test_user_can_register_with_specific_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Operator Baru',
            'email' => 'operator.baru@stockroom.id',
            'password' => 'password123',
            'role' => 'Operator',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'operator.baru@stockroom.id',
            'role' => 'Operator',
        ]);
    }

    public function test_operator_can_view_open_modules(): void
    {
        $operator = User::where('role', 'Operator')->first();

        // Operator can view inventory
        $this->actingAs($operator)->getJson('/api/items')->assertStatus(200);

        // Operator can view clients (not locked)
        $this->actingAs($operator)->getJson('/api/clients')->assertStatus(200);

        // Operator can view stocktake records (not locked)
        $this->actingAs($operator)->getJson('/api/stocktake')->assertStatus(200);
    }

    public function test_operator_is_forbidden_from_viewing_or_managing_invoices(): void
    {
        $operator = User::where('role', 'Operator')->first();

        // Operator is locked from viewing invoices
        $responseView = $this->actingAs($operator)->getJson('/api/invoices');
        $responseView->assertStatus(403);
        $responseView->assertJson([
            'success' => false,
        ]);

        // Operator is locked from creating invoices
        $responseCreate = $this->actingAs($operator)->postJson('/api/invoices', [
            'client_id' => 1,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [],
        ]);
        $responseCreate->assertStatus(403);
    }

    public function test_admin_can_view_and_manage_invoices(): void
    {
        $admin = User::where('role', 'Administrator')->first();

        // Admin can view invoices
        $this->actingAs($admin)->getJson('/api/invoices')->assertStatus(200);
    }

    public function test_operator_cannot_create_or_modify_data(): void
    {
        $operator = User::where('role', 'Operator')->first();

        // Operator cannot create item
        $response = $this->actingAs($operator)->postJson('/api/items', [
            'name' => 'Barang Ilegal Operator',
            'serial' => 'SN-ILEGAL-01',
            'category' => 'Elektronik',
            'source' => 'Vendor Test',
            'stock' => 1,
        ]);
        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
        ]);

        // Operator cannot create client
        $responseClient = $this->actingAs($operator)->postJson('/api/clients', [
            'name' => 'Client Ilegal Operator',
            'email' => 'client@ilegal.com',
        ]);
        $responseClient->assertStatus(403);

        // Operator cannot create invoice
        $responseInvoice = $this->actingAs($operator)->postJson('/api/invoices', [
            'client_id' => 1,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [],
        ]);
        $responseInvoice->assertStatus(403);
    }

    public function test_admin_can_create_data(): void
    {
        $admin = User::where('role', 'Administrator')->first();

        $response = $this->actingAs($admin)->postJson('/api/clients', [
            'name' => 'PT Karsa Digital Prima',
            'email' => 'contact@karsadigital.id',
            'phone' => '08123456789',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('clients', [
            'name' => 'PT Karsa Digital Prima',
        ]);
    }
}
