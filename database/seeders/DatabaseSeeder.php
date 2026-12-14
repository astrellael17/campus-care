<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // ==========================================
    // DATABASE SEEDER CAMPUSCARE
    // ==========================================

    public function run(): void
    {
        // Menjalankan seeder role utama CampusCare.

        $this->call([
            RoleSeeder::class,
        ]);
    }
}
