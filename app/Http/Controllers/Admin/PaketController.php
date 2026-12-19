<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaketController extends Controller
{
    private function isApiRequest(Request $request): bool
    {
        return $request->wantsJson() || $request->is('api/*');
    }

    private function parseFeatures(mixed $rawFeatures): array
    {
        if (is_array($rawFeatures)) {
            return array_values(array_filter(array_map('trim', $rawFeatures)));
        }

        if (is_string($rawFeatures) && trim($rawFeatures) !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $rawFeatures) ?: [];

            return array_values(array_filter(array_map('trim', $lines)));
        }

        return [];
    }

    private function preparePayload(Request $request, array $validated, ?Service $existingService = null): array
    {
        $validated['features'] = $this->parseFeatures($request->input('features'));
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['category'] === 'pet-hotel') {
            $dailyRates = array_filter([
                $validated['price_cat'] ?? null,
                $validated['price_dog_small'] ?? null,
                $validated['price_dog_medium'] ?? null,
                $validated['price_dog_large'] ?? null,
            ], fn ($rate) => $rate !== null && $rate > 0);

            if ((empty($validated['price']) || (int) $validated['price'] === 0) && ! empty($dailyRates)) {
                $validated['price'] = min($dailyRates);
            }
        } else {
            $validated['price_cat'] = null;
            $validated['price_dog_small'] = null;
            $validated['price_dog_medium'] = null;
            $validated['price_dog_large'] = null;
        }

        if ($request->hasFile('photo_path')) {
            if ($existingService && ! empty($existingService->photo_path) && str_starts_with($existingService->photo_path, 'storage/')) {
                Storage::disk('public')->delete(substr($existingService->photo_path, 8));
            }

            $path = $request->file('photo_path')->store('services', 'public');
            $validated['photo_path'] = 'storage/'.$path;
        }

        return $validated;
    }

    public function index(Request $request): View|JsonResponse
    {
        $services = Service::query()->orderBy('id')->get();

        if ($this->isApiRequest($request)) {
            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Daftar paket layanan berhasil diambil.',
                'data' => $services,
            ]);
        }

        return view('admin.paket', [
            'services' => $services,
        ]);
    }

    public function create(): View
    {
        return view('admin.paket-create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:grooming,pet-hotel'],
            'target_pet' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'integer', 'min:0'],
            'dp_amount' => ['required', 'integer', 'min:0'],
            'duration_note' => ['nullable', 'string', 'max:100'],
            'price_cat' => ['nullable', 'integer', 'min:0'],
            'price_dog_small' => ['nullable', 'integer', 'min:0'],
            'price_dog_medium' => ['nullable', 'integer', 'min:0'],
            'price_dog_large' => ['nullable', 'integer', 'min:0'],
            'features' => ['nullable'],
            'photo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable'],
        ]);

        $validated['price'] = (int) ($validated['price'] ?? 0);
        $payload = $this->preparePayload($request, $validated);
        $service = Service::create($payload);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Paket layanan berhasil ditambahkan.',
                'data' => $service,
            ], 201);
        }

        return redirect()
            ->route('admin.paket.index')
            ->with('success', 'Paket "'.$service->name.'" berhasil ditambahkan.');
    }

    public function show(Service $paket): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => 'Detail paket layanan berhasil diambil.',
            'data' => $paket,
        ]);
    }

    public function edit(Service $paket): View
    {
        return view('admin.paket-edit', [
            'service' => $paket,
        ]);
    }

    public function update(Request $request, Service $paket): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:grooming,pet-hotel'],
            'target_pet' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'integer', 'min:0'],
            'dp_amount' => ['required', 'integer', 'min:0'],
            'duration_note' => ['nullable', 'string', 'max:100'],
            'price_cat' => ['nullable', 'integer', 'min:0'],
            'price_dog_small' => ['nullable', 'integer', 'min:0'],
            'price_dog_medium' => ['nullable', 'integer', 'min:0'],
            'price_dog_large' => ['nullable', 'integer', 'min:0'],
            'features' => ['nullable'],
            'photo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable'],
        ]);

        $validated['price'] = (int) ($validated['price'] ?? 0);
        $payload = $this->preparePayload($request, $validated, $paket);
        $paket->update($payload);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Paket layanan berhasil diperbarui.',
                'data' => $paket->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.paket.index')
            ->with('success', 'Paket "'.$paket->name.'" berhasil diperbarui.');
    }

    public function toggle(Request $request, Service $paket): RedirectResponse|JsonResponse
    {
        $paket->is_active = ! $paket->is_active;
        $paket->save();

        $statusLabel = $paket->is_active ? 'diaktifkan' : 'dinonaktifkan';

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Paket "'.$paket->name.'" berhasil '.$statusLabel.'.',
                'data' => $paket->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.paket.index')
            ->with('success', 'Paket "'.$paket->name.'" berhasil '.$statusLabel.'.');
    }

    public function destroy(Request $request, Service $paket): RedirectResponse|JsonResponse
    {
        $serviceName = $paket->name;

        // Dicek sebelum fotonya dihapus, karena database menolak menghapus paket yang dipakai reservasi.
        if ($paket->reservations()->exists()) {
            $message = 'Paket "'.$serviceName.'" sudah dipakai di reservasi, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak bisa dipesan lagi.';

            if ($this->isApiRequest($request)) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->route('admin.paket.index')->with('error', $message);
        }

        if (! empty($paket->photo_path) && str_starts_with($paket->photo_path, 'storage/')) {
            Storage::disk('public')->delete(substr($paket->photo_path, 8));
        }

        $paket->delete();

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Paket layanan berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('admin.paket.index')
            ->with('success', 'Paket "'.$serviceName.'" berhasil dihapus.');
    }
}
