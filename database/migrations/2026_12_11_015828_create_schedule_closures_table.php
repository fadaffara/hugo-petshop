<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penutupan tanggal dan override per sel jadwal.
 *  - jam & jenis_hewan null + tutup = true : seluruh tanggal ditutup untuk layanan tsb.
 *  - layanan grooming + jam               : ubah kuota / tutup satu slot jam.
 *  - layanan pet_hotel + jenis_hewan      : ubah kapasitas / tutup kandang satu malam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_closures', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('layanan', ['grooming', 'pet_hotel', 'both']);
            $table->time('jam')->nullable();
            $table->enum('jenis_hewan', ['kucing', 'anjing'])->nullable();
            $table->boolean('tutup')->default(false);
            $table->unsignedSmallInteger('kuota')->nullable();
            $table->string('alasan', 150)->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'layanan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_closures');
    }
};
