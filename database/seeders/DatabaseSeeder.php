<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'julio@hugopetshop.id'],
            [
                'name' => 'Julio Adinugroho',
                'password' => Hash::make('password'),
            ]
        );

        if (Schema::hasColumn('users', 'role')) {
            $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        }

        Setting::current();

        $this->call([
            ScheduleSettingSeeder::class,
            ServiceSeeder::class,
            GallerySeeder::class,
        ]);
    }
}
