<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Напитки', 'slug' => 'drinks'],
            ['name' => 'Закуски', 'slug' => 'snacks'],
            ['name' => 'Горячие блюда', 'slug' => 'hot-dinner'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']]
            );
        }
    }
}

