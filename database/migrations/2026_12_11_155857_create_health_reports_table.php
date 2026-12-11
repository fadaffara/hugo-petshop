<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Health Report Card yang diisi groomer setelah reservasi selesai (satu rapor per reservasi).
     */
    public function up(): void
    {
        Schema::create('health_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('nama_groomer', 100);
            $table->decimal('berat_saat_datang', 5, 2)->nullable();
            $table->enum('kondisi_umum', ['baik', 'perlu_perhatian']);
            // Kunci perawatan yang dikerjakan: mandi, potong_kuku, bersih_telinga, sisir_bulu.
            $table->json('checklist_perawatan');
            $table->text('temuan')->nullable();
            // Maksimal 4 path foto publik, mis. "storage/health-reports/xxx.jpg".
            $table->json('foto_paths')->nullable();
            $table->text('catatan_groomer');

            $table->string('dibuat_oleh', 100)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_reports');
    }
};
