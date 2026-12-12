<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapor bisa disimpan sebagai draf dulu; draf belum terlihat oleh pelanggan.
     */
    public function up(): void
    {
        Schema::table('health_reports', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('health_reports', function (Blueprint $table) {
            $table->dropColumn('is_draft');
        });
    }
};
