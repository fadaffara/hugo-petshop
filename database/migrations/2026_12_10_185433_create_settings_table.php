<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->default('Hugo Petshop');
            $table->string('shop_address')->default('Jl. Perintis Kemerdekaan No. 45, Purwokerto');
            $table->string('shop_phone')->default('0812-3456-7890');
            $table->string('shop_email')->default('halo@hugopetshop.id');
            $table->string('weekday_open')->default('09.00');
            $table->string('weekday_close')->default('20.00');
            $table->string('weekday_last_grooming')->default('18.00');
            $table->string('sunday_open')->default('09.00');
            $table->string('sunday_close')->default('17.00');
            $table->string('sunday_last_grooming')->default('15.00');
            $table->string('dp_deadline')->default('2 jam setelah reservasi');
            $table->string('bank_account')->default('BCA · 1234 5678 90 · a.n. Julio Adinugroho');
            $table->boolean('automatic_cancellation')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};