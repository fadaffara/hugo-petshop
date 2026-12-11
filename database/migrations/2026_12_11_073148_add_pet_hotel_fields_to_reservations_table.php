<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom pendukung Pet Hotel. Nilai bawaan menjaga alur Grooming lama tetap berjalan:
     * jenis_layanan = grooming, syarat_disetujui = false. Jumlah malam memakai kolom jumlah_hari yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('jenis_layanan', 20)->default('grooming')->after('service_id'); // grooming | pet_hotel
            $table->boolean('syarat_disetujui')->default(false)->after('perlu_pertimbangan');
            $table->index(['jenis_layanan', 'tanggal']);
        });

        // Reservasi lama ikut kategori paketnya.
        DB::table('reservations')
            ->whereIn('service_id', DB::table('services')->where('category', 'pet-hotel')->select('id'))
            ->update(['jenis_layanan' => 'pet_hotel']);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['jenis_layanan', 'tanggal']);
            $table->dropColumn(['jenis_layanan', 'syarat_disetujui']);
        });
    }
};
