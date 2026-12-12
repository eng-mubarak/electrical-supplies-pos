<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();

        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'مدير النظام',
                'phone' => null,
                'password' => Hash::make('admin123'),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );

        $cashierRole = Role::where('name', 'cashier')->first();
        User::firstOrCreate(
            ['username' => 'cashier'],
            [
                'name' => 'كاشير تجريبي',
                'phone' => null,
                'password' => Hash::make('cashier123'),
                'role_id' => $cashierRole->id,
                'is_active' => true,
            ]
        );
    }
}
