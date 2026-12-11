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

    expect(Service::query()->kategori(Service::GROOMING)->count())->toBe(4)
        ->and(Service::query()->kategori(Service::PET_HOTEL)->count())->toBe(1)
        ->and(Service::query()->where('kategori', Service::PET_HOTEL)->first()->harga_large)->toBe(80000);
});
