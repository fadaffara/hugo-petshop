<?php

namespace Database\Seeders;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Seeder;

class PetSeeder extends Seeder
{
    public function run(): void
    {
        $petsByOwner = [
            'ayos@hugopetshop.id' => [
                [
                    'name' => 'Garry',
                    'species' => 'Kucing',
                    'gender' => 'Jantan',
                    'breed' => 'Munchkin',
                    'age_years' => 1,
                    'weight_kg' => 2.80,
                    'notes' => 'Sangat kooperatif saat mandi dan potong kuku, sensitif di area telinga.',
                ],
                [
                    'name' => 'Mochi',
                    'species' => 'Anjing',
                    'gender' => 'Betina',
                    'breed' => 'Pomeranian',
                    'age_years' => 2,
                    'weight_kg' => 3.50,
                    'notes' => 'Alergi parfum menyengat, pakai sampo hypoallergenic.',
                ],
            ],
            'sigit@hugopetshop.id' => [
                [
                    'name' => 'Bruno',
                    'species' => 'Anjing',
                    'gender' => 'Jantan',
                    'breed' => 'Golden Retriever',
                    'age_years' => 3,
                    'weight_kg' => 24.50,
                    'notes' => 'Aktif dan ramah, butuh pengeringan ekstra di bagian bulu leher.',
                ],
            ],
            'hani@hugopetshop.id' => [
                [
                    'name' => 'Cleo',
                    'species' => 'Kucing',
                    'gender' => 'Betina',
                    'breed' => 'Persia Peaknose',
                    'age_years' => 2,
                    'weight_kg' => 4.20,
                    'notes' => 'Bulu panjang mudah kusut di bagian perut, sisir pelan.',
                ],
                [
                    'name' => 'Oreo',
                    'species' => 'Kucing',
                    'gender' => 'Jantan',
                    'breed' => 'British Shorthair',
                    'age_years' => 1,
                    'weight_kg' => 4.80,
                    'notes' => 'Tenang saat grooming, suka camilan setelah selesai.',
                ],
            ],
            'pelanggan@hugopetshop.id' => [
                [
                    'name' => 'Milo',
                    'species' => 'Anjing',
                    'gender' => 'Jantan',
                    'breed' => 'Beagle',
                    'age_years' => 2,
                    'weight_kg' => 8.40,
                    'notes' => 'Cek kebersihan telinga secara rutin.',
                ],
            ],
        ];

        foreach ($petsByOwner as $email => $pets) {
            $owner = User::where('email', $email)->first();

            if (! $owner) {
                continue;
            }

            foreach ($pets as $petData) {
                $pet = Pet::firstOrNew([
                    'user_id' => $owner->id,
                    'name' => $petData['name'],
                ]);

                $pet->forceFill([
                    'species' => $petData['species'],
                    'gender' => $petData['gender'],
                    'breed' => $petData['breed'],
                    'age_years' => $petData['age_years'],
                    'weight_kg' => $petData['weight_kg'],
                    'hotel_size' => Pet::resolveHotelSize($petData['species'], $petData['weight_kg']),
                    'photo_path' => null,
                    'notes' => $petData['notes'],
                ])->save();
            }
        }
    }
}