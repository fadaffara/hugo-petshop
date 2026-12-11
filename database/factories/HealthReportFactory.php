<?php

namespace Database\Factories;

use App\Models\HealthReport;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthReport>
 */
class HealthReportFactory extends Factory
{
    /**
     * Rapor lengkap tanpa temuan untuk reservasi selesai; pet & pemilik mengikuti reservasinya.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory()->selesai(),
            'pet_id' => fn (array $attributes) => Reservation::find($attributes['reservation_id'])?->pet_id,
            'user_id' => fn (array $attributes) => Reservation::find($attributes['reservation_id'])?->user_id,
            'nama_groomer' => 'Dimas',
            'berat_saat_datang' => 3.5,
            'kondisi_umum' => HealthReport::KONDISI_BAIK,
            'checklist_perawatan' => array_keys(HealthReport::CHECKLIST),
            'temuan' => null,
            'foto_paths' => [],
            'catatan_groomer' => fake()->sentence(),
            'dibuat_oleh' => 'Admin',
        ];
    }

    /**
     * Ada temuan yang perlu ditindaklanjuti pemilik.
     */
    public function perluPerhatian(): static
    {
        return $this->state(fn (array $attributes) => [
            'kondisi_umum' => HealthReport::KONDISI_PERLU_PERHATIAN,
            'temuan' => 'Kutu ringan di area leher.',
        ]);
    }
}
