<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Role pengguna CampusCare
            $table->foreignId('role_id')
                ->nullable()
                ->constrained('roles')
                ->restrictOnDelete();

            // Mahasiswa, dosen, atau tenaga kependidikan
            $table->string('status_civitas', 50)
                ->nullable();

            // NIM, NIK, atau nomor identitas
            $table->string('identity_number', 50)
                ->nullable()
                ->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropConstrainedForeignId('role_id');

            $table->dropUnique('users_identity_number_unique');

            $table->dropColumn([
                'status_civitas',
                'identity_number',
            ]);
        });
    }
};
