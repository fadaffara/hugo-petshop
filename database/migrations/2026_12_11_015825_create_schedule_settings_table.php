<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('kuota_grooming_per_jam')->default(4);
            $table->unsignedSmallInteger('durasi_slot_menit')->default(60);
            // {"1":{"buka":true,"mulai":"09:00","selesai":"20:00"}, ... "0" = Minggu}
            $table->json('jam_buka');
            $table->time('istirahat_mulai')->nullable();
            $table->time('istirahat_selesai')->nullable();
            $table->time('last_slot_weekday')->default('18:00');
            $table->time('last_slot_sunday')->default('15:00');
            $table->unsignedSmallInteger('kapasitas_kucing')->default(18);
            $table->unsignedSmallInteger('kapasitas_anjing')->default(8);
            $table->time('checkin_mulai')->default('09:00');
            $table->time('checkout_batas')->default('12:00');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_settings');
    }
};
