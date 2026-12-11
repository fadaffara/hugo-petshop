<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_hewan', 80);
            $table->enum('jenis_hewan', ['kucing', 'anjing']);
            $table->enum('jenis_kelamin', ['jantan', 'betina']);
            $table->string('ras', 100)->nullable();
            $table->string('umur', 50)->nullable();
            $table->decimal('berat_kg', 5, 2);
            $table->enum('status_vaksin', ['sudah_vaksin', 'belum_vaksin', 'tidak_tahu'])->default('tidak_tahu');
            $table->text('catatan')->nullable();
            $table->string('foto_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
