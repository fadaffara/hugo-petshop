<?php

use App\Models\ScheduleSetting;
use App\Models\Service;
use Database\Seeders\ScheduleSettingSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('schedule setting seeder keeps a single row and does not overwrite admin changes', function () {
    $this->seed(ScheduleSettingSeeder::class);

    ScheduleSetting::query()->first()->update(['kuota_grooming_per_jam' => 6]);

    $this->seed(ScheduleSettingSeeder::class);

    expect(ScheduleSetting::query()->count())->toBe(1)
        ->and(ScheduleSetting::query()->first()->kuota_grooming_per_jam)->toBe(6)
        ->and(ScheduleSetting::query()->first()->jam_buka['0'])
        ->toBe(['buka' => true, 'mulai' => '09:00', 'selesai' => '17:00']);
});

test('service seeder can be rerun without duplicating packages', function () {
    $this->seed(ServiceSeeder::class);
    $this->seed(ServiceSeeder::class);

    expect(Service::query()->where('category', 'grooming')->pluck('name')->all())->toBe(['Cukur Bulu (Belum Mandi)'])
        ->and(Service::query()->where('category', 'pet-hotel')->count())->toBe(1)
        ->and(Service::query()->where('category', 'pet-hotel')->first()->price_dog_large)->toBe(80000);
});
