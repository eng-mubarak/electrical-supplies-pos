<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'كابلات وأسلاك',
            'لمبات وإضاءة',
            'مفاتيح وبرايز',
            'قواطع كهربائية',
            'أفياش ووصلات',
            'كشافات',
            'أدوات ومستلزمات كهربائية',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
