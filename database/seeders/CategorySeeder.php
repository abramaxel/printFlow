<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Jenis Layanan',
                'slug' => 'jenis-layanan',
                'description' => 'Kategori untuk jenis layanan printing (Print Only, Direct to Fabric, dll)',
                'is_active' => true,
            ],
            [
                'name' => 'Jenis Kain',
                'slug' => 'jenis-kain',
                'description' => 'Kategori untuk jenis bahan kain (Chiffon, Cotton, Satin, dll)',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }

        $this->command->info('Categories seeded.');
    }
}