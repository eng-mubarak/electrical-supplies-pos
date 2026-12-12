<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    private function productPayload(): array
    {
        return [
            'name' => 'Cable 2.5mm',
            'sku' => 'CAB-25',
            'unit_id' => $this->unit()->id,
            'purchase_price' => 40,
            'sale_price' => 55,
            'quantity' => 5,
        ];
    }

    public function test_admin_passes_permission_checks_without_assigned_permissions(): void
    {
        $admin = $this->user('admin');

        $this->assertEquals(0, $admin->role->permissions()->count());
        $this->assertTrue($admin->hasPermission('products.create'));

        $this->actingAsApi($admin)
            ->postJson('/api/products', $this->productPayload())
            ->assertCreated();
    }

    public function test_cashier_can_view_products(): void
    {
        $this->actingAsApi($this->user('cashier'))
            ->getJson('/api/products')
            ->assertOk();
    }

    public function test_cashier_cannot_create_products(): void
    {
        $this->actingAsApi($this->user('cashier'))
            ->postJson('/api/products', $this->productPayload())
            ->assertForbidden()
            ->assertJsonPath('message', 'ليس لديك صلاحية لتنفيذ هذه العملية');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_cashier_cannot_open_reports(): void
    {
        $this->actingAsApi($this->user('cashier'))
            ->getJson('/api/reports/sales')
            ->assertForbidden();
    }

    public function test_role_without_permissions_is_blocked(): void
    {
        $role = Role::create(['name' => 'viewer', 'name_ar' => 'مشاهد']);
        $user = $this->user('viewer');

        $this->actingAsApi($user)->getJson('/api/products')->assertForbidden();

        $role->permissions()->sync(Permission::where('name', 'products.view')->pluck('id'));
        $this->actingAsApi($user)->getJson('/api/products')->assertOk();
    }

    public function test_inactive_user_is_rejected_even_with_a_valid_session(): void
    {
        $user = $this->user('admin', ['is_active' => false]);

        $this->actingAsApi($user)
            ->getJson('/api/products')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'غير مصرح لك بالدخول');
    }

    public function test_user_endpoints_require_users_manage_permission(): void
    {
        $this->actingAsApi($this->user('manager'))
            ->getJson('/api/users')
            ->assertForbidden();

        $this->actingAsApi($this->user('admin'))
            ->getJson('/api/users')
            ->assertOk();
    }
}
