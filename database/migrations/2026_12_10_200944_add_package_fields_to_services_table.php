<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('name')->after('id');
            $table->string('category')->default('grooming')->after('name'); // grooming | pet-hotel
            $table->string('target_pet')->nullable()->after('category'); // Anjing | Kucing | Anjing & Kucing
            $table->unsignedInteger('price')->default(0)->after('target_pet');
            $table->unsignedInteger('dp_amount')->default(0)->after('price');
            $table->string('duration_note')->nullable()->after('dp_amount');
            $table->unsignedInteger('price_cat')->nullable()->after('duration_note');
            $table->unsignedInteger('price_dog_small')->nullable()->after('price_cat');
            $table->unsignedInteger('price_dog_medium')->nullable()->after('price_dog_small');
            $table->unsignedInteger('price_dog_large')->nullable()->after('price_dog_medium');
            $table->json('features')->nullable()->after('price_dog_large');
            $table->string('photo_path')->nullable()->after('features');
            $table->boolean('is_active')->default(true)->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'category',
                'target_pet',
                'price',
                'dp_amount',
                'duration_note',
                'price_cat',
                'price_dog_small',
                'price_dog_medium',
                'price_dog_large',
                'features',
                'photo_path',
                'is_active',
            ]);
        });
    }
};