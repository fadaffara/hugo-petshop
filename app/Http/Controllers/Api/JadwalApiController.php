<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * REST API (GET, JSON) untuk jadwal grooming: pengaturan, paket aktif, penutupan, dan slot per tanggal.
 */
class JadwalApiController extends Controller
{
    /**
     * Pengaturan jadwal aktif, paket grooming aktif, dan penutupan mulai hari ini.
     */
    public function index(): JsonResponse
    {
        $setting = ScheduleSetting::current();

        $services = Service::query()
            ->where('category', 'grooming')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $closures = ScheduleClosure::query()
            ->whereDate('tanggal', '>=', today()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Jadwal & kuota operasional berhasil diambil.',
            'data' => [
                'pengaturan' => $this->settingPayload($setting),
                'layanan' => $services->map(fn (Service $service): array => [
                    'id' => $service->id,
                    'nama' => $service->name,
                    'target_hewan' => $service->target_pet,
                    'harga' => (int) $service->price,
                    'dp' => min(max((int) $service->dp_amount, 0), (int) $service->price),
                    'durasi' => $service->duration_note,
                    'fitur' => $service->features ?? [],
                ])->values(),
                'penutupan' => $closures->map(fn (ScheduleClosure $closure): array => $this->closurePayload($closure))->values(),
            ],
        ]);
    }

    /**
     * Detail satu penutupan / perubahan kuota (tanggal tutup toko, jam ditutup, atau kuota khusus).
     */
    public function show(ScheduleClosure $closure): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Detail penutupan jadwal berhasil diambil.',
            'data' => $this->closurePayload($closure),
        ]);
    }

    /**
     * Slot jam grooming beserta sisa kuota pada ?tanggal=YYYY-MM-DD.
     */
    public function slots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ], [
            'tanggal.required' => 'Parameter tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['tanggal'])->startOfDay();
        $availability = ScheduleSetting::current()->groomingAvailability($date);

        return response()->json([
            'status' => 'success',
            'message' => 'Slot grooming berhasil diambil.',
            'data' => [
                'tanggal' => $date->toDateString(),
                'tutup' => $availability['tutup'],
                'alasan' => $availability['alasan'],
                'jumlah_tersedia' => collect($availability['slot'])->where('tersedia', true)->count(),
                'slot' => $availability['slot'],
            ],
        ]);
    }

    /**
     * @return array{id: int, tanggal: string, layanan: string, jam: ?string, jenis_hewan: ?string, tutup: bool, tutup_tanggal: bool, kuota: ?int, alasan: ?string}
     */
    private function closurePayload(ScheduleClosure $closure): array
    {
        return [
            'id' => $closure->id,
            'tanggal' => $closure->tanggal->toDateString(),
            'layanan' => $closure->layanan,
            'jam' => ScheduleSetting::toHourMinute($closure->jam),
            'jenis_hewan' => $closure->jenis_hewan,
            'tutup' => (bool) $closure->tutup,
            'tutup_tanggal' => $closure->isTutupTanggal(),
            'kuota' => $closure->kuota,
            'alasan' => $closure->alasan,
        ];
    }

    /**
     * @return array{
     *     kuota_grooming_per_jam: int,
     *     durasi_slot_menit: int,
     *     jam_buka: list<array{hari: string, buka: bool, mulai: string, selesai: string}>,
     *     istirahat: array{mulai: ?string, selesai: ?string},
     *     slot_terakhir: array{senin_sabtu: ?string, minggu: ?string},
     *     pet_hotel: array{kapasitas_kucing: int, kapasitas_anjing: int, checkin_mulai: ?string, checkout_batas: ?string}
     * }
     */
    private function settingPayload(ScheduleSetting $setting): array
    {
        $openingHours = [];

        foreach (ScheduleSetting::HARI as $dayOfWeek => $dayName) {
            $day = $setting->jam_buka[(string) $dayOfWeek] ?? [];

            $openingHours[] = [
                'hari' => $dayName,
                'buka' => (bool) ($day['buka'] ?? false),
                'mulai' => ScheduleSetting::toHourMinute($day['mulai'] ?? null) ?? '09:00',
                'selesai' => ScheduleSetting::toHourMinute($day['selesai'] ?? null) ?? '17:00',
            ];
        }

        return [
            'kuota_grooming_per_jam' => $setting->kuota_grooming_per_jam,
            'durasi_slot_menit' => $setting->durasi_slot_menit,
            'jam_buka' => $openingHours,
            'istirahat' => [
                'mulai' => ScheduleSetting::toHourMinute($setting->istirahat_mulai),
                'selesai' => ScheduleSetting::toHourMinute($setting->istirahat_selesai),
            ],
            'slot_terakhir' => [
                'senin_sabtu' => ScheduleSetting::toHourMinute($setting->last_slot_weekday),
                'minggu' => ScheduleSetting::toHourMinute($setting->last_slot_sunday),
            ],
            'pet_hotel' => [
                'kapasitas_kucing' => (int) $setting->kapasitas_kucing,
                'kapasitas_anjing' => (int) $setting->kapasitas_anjing,
                'checkin_mulai' => ScheduleSetting::toHourMinute($setting->checkin_mulai),
                'checkout_batas' => ScheduleSetting::toHourMinute($setting->checkout_batas),
            ],
        ];
    }
}
