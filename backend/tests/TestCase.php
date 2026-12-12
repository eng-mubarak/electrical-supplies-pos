<?php

namespace Tests;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // كل اختبار يبدأ بأدوار وصلاحيات النظام الحقيقية (نفس الـ seeders)
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    protected function role(string $name): Role
    {
        return Role::where('name', $name)->firstOrFail();
    }

    /**
     * مستخدم بالدور المطلوب. admin/manager/cashier موجودة من الـ seeder.
     */
    protected function user(string $roleName = 'admin', array $attributes = []): User
    {
        static $counter = 0;
        $counter++;

        return User::create(array_merge([
            'name' => ucfirst($roleName).' User '.$counter,
            'username' => $roleName.'_'.$counter.'_'.substr(md5(uniqid('', true)), 0, 6),
            'phone' => null,
            'password' => Hash::make('password'),
            'role_id' => $this->role($roleName)->id,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * تسجيل الدخول في الاختبار عبر Sanctum (بدون الحاجة لتوكن حقيقي).
     */
    protected function actingAsApi(User $user): static
    {
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    protected function unit(string $name = 'piece'): Unit
    {
        return Unit::firstOrCreate(['name' => $name], ['name_ar' => 'قطعة']);
    }

    protected function product(array $attributes = []): Product
    {
        static $i = 0;
        $i++;

        return Product::create(array_merge([
            'name' => 'Product '.$i,
            'sku' => 'SKU-'.$i,
            'unit_id' => $this->unit()->id,
            'purchase_price' => 40,
            'sale_price' => 50,
            'quantity' => 10,
            'min_quantity' => 2,
            'is_active' => true,
        ], $attributes));
    }

    protected function customer(array $attributes = []): Customer
    {
        static $i = 0;
        $i++;

        return Customer::create(array_merge([
            'name' => 'Customer '.$i,
            'phone' => '05000000'.$i,
            'balance' => 0,
        ], $attributes));
    }

    protected function supplier(array $attributes = []): Supplier
    {
        static $i = 0;
        $i++;

        return Supplier::create(array_merge([
            'name' => 'Supplier '.$i,
            'phone' => '05111111'.$i,
            'balance' => 0,
        ], $attributes));
    }
}
