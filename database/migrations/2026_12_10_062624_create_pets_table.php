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
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('species'); // Kucing atau Anjing
            $table->string('gender'); // Jantan atau Betina
            $table->string('breed');
            $table->unsignedInteger('age_years')->default(1);
            $table->decimal('weight_kg', 5, 2);
            $table->string('hotel_size'); // Kucing, Small (<= 4 kg), Medium (4-10 kg), Large (> 10 kg)
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};