<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['grooming', 'pet_hotel']);
            $table->string('nama_paket', 100);
            $table->string('deskripsi')->nullable();
            $table->enum('jenis_hewan', ['anjing', 'kucing', 'semua'])->default('semua');
            $table->unsignedInteger('harga')->nullable();
            $table->unsignedInteger('harga_small')->nullable();
            $table->unsignedInteger('harga_medium')->nullable();
            $table->unsignedInteger('harga_large')->nullable();
            $table->unsignedInteger('harga_kucing')->nullable();
            $table->json('isi_paket')->nullable();
            $table->json('syarat')->nullable();
            $table->unsignedSmallInteger('durasi_menit')->nullable();
            $table->unsignedTinyInteger('custom_dp_persen')->nullable();
            $table->string('foto_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kategori', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
