<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel users dipakai bersama oleh dua role: admin (panel /admin) dan customer (pelanggan).
 * Kolom hanya ditambahkan bila belum ada, supaya aman dijalankan di database tim yang sudah berbeda-beda.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isAddingRole = ! Schema::hasColumn('users', 'role');

        Schema::table('users', function (Blueprint $table) use ($isAddingRole) {
            if (! Schema::hasColumn('users', 'no_wa')) {
                $table->string('no_wa', 20)->nullable()->after('email');
            }

            if ($isAddingRole) {
                $table->string('role', 20)->default('customer')->after('password')->index();
            }
        });

        // Sebelum migration ini hanya akun admin yang ada (pelanggan belum punya akun),
        // jadi akun lama dijadikan admin agar tidak terkunci dari panelnya sendiri.
        if ($isAddingRole) {
            DB::table('users')->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropIndex(['role']);
                $table->dropColumn('role');
            }

            if (Schema::hasColumn('users', 'no_wa')) {
                $table->dropColumn('no_wa');
            }
        });
    }
};
