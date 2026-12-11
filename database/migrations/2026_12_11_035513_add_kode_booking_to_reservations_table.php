<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Kode yang ditunjukkan ke pelanggan & admin, mis. GRM-261215-7K3Q.
            $table->string('kode_booking', 20)->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(['kode_booking']);
            $table->dropColumn('kode_booking');
        });
    }
};
