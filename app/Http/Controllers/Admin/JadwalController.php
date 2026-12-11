<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    /**
     * Pengaturan jadwal aktif beserta penutupan / override jadwal mulai hari ini.
     */
    public function index(Request $request): View|JsonResponse
    {
        $setting = ScheduleSetting::current();

        $closures = ScheduleClosure::query()
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->orderBy('id')
            ->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => [
                    'setting' => $setting,
                    'closures' => $closures,
                ],
            ]);
        }

        return view('admin.jadwal', [
            'setting' => $setting,
            'closures' => $closures,
        ]);
    }

    /**
     * Perbarui kuota grooming, durasi slot, jam operasional & istirahat, serta kapasitas kandang.
     */
    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $dayKeys = array_keys(ScheduleSetting::HARI);

        $validated = $request->validate([
            'kuota_grooming_per_jam' => ['required', 'integer', 'min:1', 'max:50'],
            'durasi_slot_menit' => ['required', 'integer', Rule::in([30, 45, 60, 90, 120])],
            'hari' => ['required', 'array', 'required_array_keys:'.implode(',', $dayKeys)],
            'hari.*.buka' => ['nullable', 'boolean'],
            'hari.*.mulai' => ['required', 'date_format:H:i'],
            'hari.*.selesai' => ['required', 'date_format:H:i', 'after:hari.*.mulai'],
            'istirahat_mulai' => ['nullable', 'required_with:istirahat_selesai', 'date_format:H:i'],
            'istirahat_selesai' => ['nullable', 'required_with:istirahat_mulai', 'date_format:H:i', 'after:istirahat_mulai'],
            'last_slot_weekday' => ['required', 'date_format:H:i'],
            'last_slot_sunday' => ['required', 'date_format:H:i'],
            'kapasitas_kucing' => ['required', 'integer', 'min:0', 'max:200'],
            'kapasitas_anjing' => ['required', 'integer', 'min:0', 'max:200'],
            'checkin_mulai' => ['required', 'date_format:H:i'],
            'checkout_batas' => ['required', 'date_format:H:i'],
        ], [
            'kuota_grooming_per_jam.required' => 'Kuota grooming per jam wajib diisi.',
            'kuota_grooming_per_jam.min' => 'Kuota grooming per jam minimal 1.',
            'durasi_slot_menit.in' => 'Durasi slot harus 30, 45, 60, 90, atau 120 menit.',
            'hari.required_array_keys' => 'Jam operasional ketujuh hari wajib diisi.',
            'hari.*.mulai.date_format' => 'Format jam buka harus JJ:MM.',
            'hari.*.selesai.date_format' => 'Format jam tutup harus JJ:MM.',
            'hari.*.selesai.after' => 'Jam tutup harus setelah jam buka.',
            'istirahat_mulai.required_with' => 'Isi jam mulai istirahat.',
            'istirahat_selesai.required_with' => 'Isi jam selesai istirahat.',
            'istirahat_selesai.after' => 'Jam selesai istirahat harus setelah jam mulai.',
            'kapasitas_kucing.required' => 'Kapasitas kandang kucing wajib diisi.',
            'kapasitas_anjing.required' => 'Kapasitas kandang anjing wajib diisi.',
        ]);

        $openingHours = [];

        foreach ($dayKeys as $dayOfWeek) {
            $day = $validated['hari'][$dayOfWeek];

            $openingHours[(string) $dayOfWeek] = [
                'buka' => (bool) ($day['buka'] ?? false),
                'mulai' => $day['mulai'],
                'selesai' => $day['selesai'],
            ];
        }

        $setting = ScheduleSetting::current();
        $setting->update([
            'kuota_grooming_per_jam' => $validated['kuota_grooming_per_jam'],
            'durasi_slot_menit' => $validated['durasi_slot_menit'],
            'jam_buka' => $openingHours,
            'istirahat_mulai' => $validated['istirahat_mulai'] ?? null,
            'istirahat_selesai' => $validated['istirahat_selesai'] ?? null,
            'last_slot_weekday' => $validated['last_slot_weekday'],
            'last_slot_sunday' => $validated['last_slot_sunday'],
            'kapasitas_kucing' => $validated['kapasitas_kucing'],
            'kapasitas_anjing' => $validated['kapasitas_anjing'],
            'checkin_mulai' => $validated['checkin_mulai'],
            'checkout_batas' => $validated['checkout_batas'],
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Pengaturan jadwal berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Pengaturan jadwal berhasil diperbarui.');
    }
}
