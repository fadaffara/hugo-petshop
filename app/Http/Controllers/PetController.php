<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetController extends Controller
{
    private function isApiRequest(Request $request): bool
    {
        return $request->wantsJson() || $request->is('api/*');
    }

    private function authorizeOwner(Request $request, Pet $pet): void
    {
        if (
            Schema::hasColumn('pets', 'user_id')
            && $request->user()
            && (int) $pet->user_id !== (int) $request->user()->id
        ) {
            abort(403, 'Anda tidak memiliki akses ke data anabul ini.');
        }
    }

    /**
     * Terima berat dengan koma maupun titik desimal (mis. "5,6" menjadi "5.6") sebelum divalidasi.
     */
    private function normalizeWeightInput(Request $request): void
    {
        if (is_string($request->input('weight_kg'))) {
            $request->merge(['weight_kg' => str_replace(',', '.', trim($request->input('weight_kg')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'species.in' => 'Jenis anabul harus Kucing atau Anjing.',
            'gender.in' => 'Jenis kelamin harus Jantan atau Betina.',
            'age.integer' => 'Umur ditulis dalam angka tahun.',
            'age.min' => 'Umur tidak boleh negatif.',
            'weight_kg.min' => 'Berat minimal 0,1 kg.',
            'photo_path.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    private function preparePayload(Request $request, array $validated, ?Pet $existingPet = null): array
    {
        if (Schema::hasColumn('pets', 'user_id') && $request->user() && ! $existingPet) {
            $validated['user_id'] = $request->user()->id;
        }

        if (array_key_exists('age', $validated)) {
            $numericAge = preg_replace('/[^0-9]/', '', (string) ($validated['age'] ?? ''));

            if (Schema::hasColumn('pets', 'age_years') && ! Schema::hasColumn('pets', 'age')) {
                $validated['age_years'] = $numericAge !== '' ? (int) $numericAge : 0;
                unset($validated['age']);
            } elseif (Schema::hasColumn('pets', 'age_months') && ! Schema::hasColumn('pets', 'age')) {
                $validated['age_months'] = $numericAge !== '' ? (int) $numericAge : 0;
                unset($validated['age']);
            } elseif (! Schema::hasColumn('pets', 'age')) {
                unset($validated['age']);
            }
        }

        if (Schema::hasColumn('pets', 'hotel_size')) {
            $species = (string) ($validated['species'] ?? ($existingPet?->species ?? ''));
            $weight = (float) ($validated['weight_kg'] ?? ($existingPet?->weight_kg ?? 0));

            if (method_exists(Pet::class, 'resolveHotelSize')) {
                $validated['hotel_size'] = Pet::resolveHotelSize($species, $weight);
            } else {
                $validated['hotel_size'] = strtolower(trim($species)) === 'kucing'
                    ? 'Kucing'
                    : ($weight <= 4 ? 'Small (<= 4 kg)' : ($weight <= 10 ? 'Medium (4-10 kg)' : 'Large (> 10 kg)'));
            }
        }

        if ($request->hasFile('photo_path')) {
            if ($existingPet && ! empty($existingPet->photo_path) && str_starts_with($existingPet->photo_path, 'storage/')) {
                Storage::disk('public')->delete(substr($existingPet->photo_path, 8));
            }

            $path = $request->file('photo_path')->store('pets', 'public');
            $validated['photo_path'] = 'storage/'.$path;
        }

        return $validated;
    }

    public function index(Request $request): View|JsonResponse
    {
        $query = Pet::query();

        if (Schema::hasColumn('pets', 'user_id') && $request->user()) {
            $query->where('user_id', $request->user()->id);
        }

        $pets = $query->latest()->get();

        if ($this->isApiRequest($request)) {
            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Daftar data anabul berhasil diambil.',
                'data' => $pets,
            ]);
        }

        return view('user.anabul', [
            'pageTitle' => 'Anabul Saya',
            'pets' => $pets,
        ]);
    }

    public function create(): View
    {
        return view('user.anabul-create', [
            'pageTitle' => 'Tambah Anabul',
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->normalizeWeightInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(['Kucing', 'Anjing'])],
            'gender' => ['required', Rule::in(['Jantan', 'Betina'])],
            'breed' => ['required', 'string', 'max:100'],
            'age' => ['nullable', 'integer', 'min:0', 'max:40'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:200'],
            'photo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], $this->validationMessages());

        $payload = $this->preparePayload($request, $validated);
        $pet = Pet::create($payload);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Data anabul berhasil ditambahkan.',
                'data' => $pet,
            ], 201);
        }

        return redirect()
            ->route('anabul.index')
            ->with('success', 'Data anabul '.$pet->name.' berhasil ditambahkan.');
    }

    public function show(Request $request, Pet $pet): JsonResponse
    {
        $this->authorizeOwner($request, $pet);

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => 'Detail data anabul berhasil diambil.',
            'data' => $pet,
        ]);
    }

    public function edit(Request $request, Pet $pet): View
    {
        $this->authorizeOwner($request, $pet);

        return view('user.anabul-edit', [
            'pageTitle' => 'Edit Anabul',
            'pet' => $pet,
        ]);
    }

    public function update(Request $request, Pet $pet): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($request, $pet);
        $this->normalizeWeightInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(['Kucing', 'Anjing'])],
            'gender' => ['required', Rule::in(['Jantan', 'Betina'])],
            'breed' => ['required', 'string', 'max:100'],
            'age' => ['nullable', 'integer', 'min:0', 'max:40'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:200'],
            'photo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], $this->validationMessages());

        $payload = $this->preparePayload($request, $validated, $pet);
        $pet->update($payload);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Data anabul berhasil diperbarui.',
                'data' => $pet->fresh(),
            ]);
        }

        return redirect()
            ->route('anabul.index')
            ->with('success', 'Data anabul '.$pet->name.' berhasil diperbarui.');
    }

    public function destroy(Request $request, Pet $pet): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($request, $pet);

        $petName = $pet->name;

        $hasActiveReservation = Reservation::query()
            ->where('pet_id', $pet->id)
            ->whereIn('status', [Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI])
            ->exists();

        if ($hasActiveReservation) {
            $message = "{$petName} masih punya reservasi aktif, jadi belum bisa dihapus. Hapus setelah reservasinya selesai atau dibatalkan.";

            if ($this->isApiRequest($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->route('anabul.index')->withErrors(['pet' => $message]);
        }

        if (! empty($pet->photo_path) && str_starts_with($pet->photo_path, 'storage/')) {
            Storage::disk('public')->delete(substr($pet->photo_path, 8));
        }

        $pet->delete();

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Data anabul berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('anabul.index')
            ->with('success', 'Data anabul '.$petName.' berhasil dihapus.');
    }
}
