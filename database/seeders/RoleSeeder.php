<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // ==========================================
        // ROLE UTAMA CAMPUSCARE
        // ==========================================

        $roles = [

            [
                'name' => 'pengguna',
                'display_name' => 'Pengguna',
            ],

            [
                'name' => 'divisi_penanganan',
                'display_name' => 'Divisi Penanganan',
            ],

            [
                'name' => 'divisi_riset',
                'display_name' => 'Divisi Riset',
            ],

            [
                'name' => 'admin',
                'display_name' => 'Administrator',
            ],

        ];


        // ==========================================
        // SIMPAN DAN PERBARUI ROLE
        // ==========================================

        foreach ($roles as $role) {

            Role::updateOrCreate(
                [
                    'name' => $role['name'],
                ],
                [
                    'display_name' => $role['display_name'],
                ]
            );

        }
    }
}
