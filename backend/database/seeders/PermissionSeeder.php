<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Products
            ['name' => 'products.view', 'name_ar' => 'عرض المنتجات', 'group' => 'products'],
            ['name' => 'products.create', 'name_ar' => 'إضافة منتج', 'group' => 'products'],
            ['name' => 'products.edit', 'name_ar' => 'تعديل منتج', 'group' => 'products'],
            ['name' => 'products.delete', 'name_ar' => 'حذف منتج', 'group' => 'products'],
            ['name' => 'products.edit_purchase_price', 'name_ar' => 'تعديل سعر الشراء', 'group' => 'products'],

            // Sales / POS
            ['name' => 'sales.create', 'name_ar' => 'إنشاء فاتورة بيع', 'group' => 'sales'],
            ['name' => 'sales.edit_price', 'name_ar' => 'تعديل سعر البيع أثناء البيع', 'group' => 'sales'],
            ['name' => 'sales.delete', 'name_ar' => 'حذف/إلغاء فاتورة بيع', 'group' => 'sales'],
            ['name' => 'sales.return', 'name_ar' => 'عمل مرتجع بيع', 'group' => 'sales'],

            // Purchases
            ['name' => 'purchases.create', 'name_ar' => 'إنشاء فاتورة شراء', 'group' => 'purchases'],
            ['name' => 'purchases.delete', 'name_ar' => 'حذف فاتورة شراء', 'group' => 'purchases'],
            ['name' => 'purchases.return', 'name_ar' => 'عمل مرتجع شراء', 'group' => 'purchases'],

            // Customers / Suppliers
            ['name' => 'customers.manage', 'name_ar' => 'إدارة العملاء', 'group' => 'customers'],
            ['name' => 'customers.collect_payment', 'name_ar' => 'تحصيل دفعات من العملاء', 'group' => 'customers'],
            ['name' => 'suppliers.manage', 'name_ar' => 'إدارة الموردين', 'group' => 'suppliers'],
            ['name' => 'suppliers.pay_payment', 'name_ar' => 'دفع مستحقات للموردين', 'group' => 'suppliers'],

            // Reports & Users
            ['name' => 'reports.view', 'name_ar' => 'عرض التقارير', 'group' => 'reports'],
            ['name' => 'users.manage', 'name_ar' => 'إدارة المستخدمين والصلاحيات', 'group' => 'users'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission['name']], $permission);
        }

        // Manager: كل شيء ما عدا إدارة المستخدمين
        $manager = Role::where('name', 'manager')->first();
        $manager->permissions()->sync(
            Permission::where('name', '!=', 'users.manage')->pluck('id')
        );

        // Cashier: صلاحيات محدودة جدًا
        $cashier = Role::where('name', 'cashier')->first();
        $cashier->permissions()->sync(
            Permission::whereIn('name', [
                'products.view',
                'sales.create',
                'customers.manage',
            ])->pluck('id')
        );

        // Admin: لا يحتاج صلاحيات مسندة، الكود يمنحه كل شيء تلقائيًا (User::hasPermission)
    }
}
