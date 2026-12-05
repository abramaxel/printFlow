<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            SizeSeeder::class,
            MaterialSeeder::class,
            ServiceSeeder::class,
            ProcessingDurationSeeder::class,
            SuperAdminSeeder::class,
            BusinessSeeder::class, // ← TAMBAH INI
        ]);
    }
}