<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Form di Figma tidak menanyakan kondisi umum, jadi rapor baru membiarkannya kosong.
     */
    public function up(): void
    {
        Schema::table('health_reports', function (Blueprint $table) {
            $table->enum('kondisi_umum', ['baik', 'perlu_perhatian'])->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('health_reports')->whereNull('kondisi_umum')->update(['kondisi_umum' => 'baik']);

        Schema::table('health_reports', function (Blueprint $table) {
            $table->enum('kondisi_umum', ['baik', 'perlu_perhatian'])->nullable(false)->change();
        });
    }
};
