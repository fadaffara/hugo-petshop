<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Paket Anjing',
                'category' => 'grooming',
                'target_pet' => 'Anjing',
                'price' => 75000,
                'dp_amount' => 20000,
                'duration_note' => 'durasi ± 60 menit',
                'price_cat' => null,
                'price_dog_small' => null,
                'price_dog_medium' => null,
                'price_dog_large' => null,
                'features' => [
                    'Mandi & keringkan',
                    'Potong kuku',
                    'Bersihkan telinga',
                    'Sisir bulu & parfum',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Paket Kucing',
                'category' => 'grooming',
                'target_pet' => 'Kucing',
                'price' => 65000,
                'dp_amount' => 20000,
                'duration_note' => 'durasi ± 45 menit',
                'price_cat' => null,
                'price_dog_small' => null,
                'price_dog_medium' => null,
                'price_dog_large' => null,
                'features' => [
                    'Mandi & keringkan',
                    'Potong kuku',
                    'Bersihkan telinga',
                    'Sisir bulu & parfum',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Cukur Bulu (Belum Mandi)',
                'category' => 'grooming',
                'target_pet' => 'Anjing & Kucing',
                'price' => 75000,
                'dp_amount' => 20000,
                'duration_note' => 'durasi ± 60 menit',
                'price_cat' => null,
                'price_dog_small' => null,
                'price_dog_medium' => null,
                'price_dog_large' => null,
                'features' => [
                    'Cukur bulu seluruh badan',
                    'Rapikan bulu wajah & kaki',
                    'Potong kuku',
                    'Belum termasuk mandi',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Pet Hotel',
                'category' => 'pet-hotel',
                'target_pet' => 'Anjing & Kucing',
                'price' => 40000,
                'dp_amount' => 25000,
                'duration_note' => 'check-out maks. 12.00',
                'price_cat' => 45000,
                'price_dog_small' => 40000,
                'price_dog_medium' => 60000,
                'price_dog_large' => 80000,
                'features' => [
                    'Kandang bersih & nyaman',
                    'Makan 2x sehari',
                    'Update foto & video harian',
                    'Waktu bermain rutin',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($packages as $package) {
            Service::updateOrCreate(
                ['name' => $package['name']],
                $package
            );
        }
    }
}
