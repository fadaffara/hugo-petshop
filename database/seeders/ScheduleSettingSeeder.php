<?php

namespace Database\Seeders;

use App\Models\ScheduleSetting;
use Illuminate\Database\Seeder;

class ScheduleSettingSeeder extends Seeder
{
    /**
     * Isi satu baris pengaturan jadwal bawaan (lihat ScheduleSetting::defaults()).
     *
     * Bila baris sudah ada (mis. sudah diubah admin), seeder tidak menimpanya
     * dan tidak membuat baris kedua.
     */
    public function run(): void
    {
        ScheduleSetting::current();
    }
}
