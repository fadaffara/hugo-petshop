<?php

use App\Models\HealthReport;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReservationSeeder;
use Database\Seeders\ScheduleSettingSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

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

test('reservation seeder provides a sample for every status, a rejected proof, and a filled health report', function () {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);
    $this->seed(ReservationSeeder::class);

    $demoSamples = fn () => Reservation::query()->where('kode_booking', 'like', '%-DEMO-%');
    $statuses = $demoSamples()->pluck('status')->unique()->sort()->values()->all();

    expect($statuses)->toBe(collect(array_keys(Reservation::STATUS_LABEL))->sort()->values()->all())
        ->and($demoSamples()->count())->toBe(8)
        ->and($demoSamples()->where('status', Reservation::MENUNGGU_PEMBAYARAN)->whereNotNull('ditolak_at')->count())->toBe(1)
        ->and($demoSamples()->where('jenis_layanan', Reservation::LAYANAN_PET_HOTEL)->count())->toBe(1);

    $report = HealthReport::query()->whereHas('reservation', fn ($query) => $query->where('kode_booking', 'like', '%-DEMO-%'))->sole();

    expect($report->reservation->status)->toBe(Reservation::SELESAI)
        ->and($report->user_id)->toBe($report->reservation->user_id)
        ->and($report->photos())->toHaveCount(4)
        ->and($demoSamples()->where('status', Reservation::SELESAI)->doesntHave('healthReport')->count())->toBe(1);
});

test('every seeded reservation detail page renders for its owner', function () {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    Reservation::query()->with('user')->get()->each(function (Reservation $reservation) {
        $this->actingAs($reservation->user)
            ->get(route('riwayat.show', $reservation))
            ->assertOk()
            ->assertSee('#'.$reservation->kode_booking);
    });
});

test('seeded reservations are created before they are paid, approved, rejected, cancelled, or reported', function () {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $reservations = Reservation::query()->with('healthReport')->get();

    expect($reservations)->not->toBeEmpty();

    $reservations->each(function (Reservation $reservation) {
        $laterSteps = collect([
            $reservation->bukti_uploaded_at,
            $reservation->dp_dibayar_at,
            $reservation->disetujui_at,
            $reservation->ditolak_at,
            $reservation->dibatalkan_at,
            $reservation->selesai_at,
        ])->filter();

        $laterSteps->each(fn ($time) => expect($reservation->created_at->lte($time))
            ->toBeTrue("{$reservation->kode_booking} dibuat setelah langkah berikutnya"));

        if ($reservation->healthReport && $reservation->selesai_at) {
            expect($reservation->healthReport->created_at->gte($reservation->selesai_at))
                ->toBeTrue("Health Report {$reservation->kode_booking} dikirim sebelum layanan selesai");
        }
    });
});
