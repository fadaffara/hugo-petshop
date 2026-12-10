<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'julio@hugopetshop.id'],
            [
                'name' => 'Julio Adinugroho',
                'password' => Hash::make('password'),
            ]
        );

        Setting::current();
    }
}