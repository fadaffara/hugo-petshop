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

        $customers = [
            ['name' => 'Ucup', 'email' => 'ucup@hugopetshop.id'],
            ['name' => 'Ayos', 'email' => 'ayos@hugopetshop.id'],
            ['name' => 'Sigit', 'email' => 'sigit@hugopetshop.id'],
            ['name' => 'Hani', 'email' => 'hani@hugopetshop.id'],
        ];

        $userRole = defined(User::class.'::ROLE_USER') ? User::ROLE_USER : 'user';


        foreach ($customers as $data) {
            $customer = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                ]
            );

            if (Schema::hasColumn('users', 'role')) {
                $customer->forceFill(['role' => $userRole])->save();
            }
        }

        Setting::current();

        $this->call([
            ScheduleSettingSeeder::class,
            ServiceSeeder::class,
            GallerySeeder::class,
            PetSeeder::class,
            ReservationSeeder::class,
        ]);
    }
}
