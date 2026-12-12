<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'name_ar' => 'مدير النظام'],
            ['name' => 'manager', 'name_ar' => 'مدير المحل'],
            ['name' => 'cashier', 'name_ar' => 'كاشير'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }
}
