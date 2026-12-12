<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'piece', 'name_ar' => 'قطعة'],
            ['name' => 'meter', 'name_ar' => 'متر'],
            ['name' => 'roll', 'name_ar' => 'لفة'],
            ['name' => 'carton', 'name_ar' => 'كرتونة'],
            ['name' => 'box', 'name_ar' => 'علبة'],
        ];

        foreach ($units as $unit) {
            Unit::firstOrCreate(['name' => $unit['name']], $unit);
        }
    }
}
