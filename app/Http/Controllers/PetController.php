<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetController extends Controller
{
    private function dummyPets(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Momo',
                'species' => 'Kucing',
                'gender' => 'Betina',
                'breed' => 'Persia',
                'age' => '2 tahun',
                'weight' => '3,8 kg',
                'hotel_size' => 'Kucing',
                'notes' => 'Takut hair dryer, lebih tenang kalau dipegang pelan (Groom)',
                'reservations_count' => 4,
                'reports_count' => 2,
                'photo' => null,
            ],
            [
                'id' => 2,
                'name' => 'Coco',
                'species' => 'Anjing',
                'gender' => 'Jantan',
                'breed' => 'Pomeranian',
                'age' => '3 tahun',
                'weight' => '3,2 kg',
                'hotel_size' => 'Small (<= 4 kg)',
                'notes' => 'Alergi sampo wangi, pakai sampo bawaan sendiri (Groom)',
                'reservations_count' => 2,
                'reports_count' => 1,
                'photo' => null,
            ],
            [
                'id' => 3,
                'name' => 'Bruno',
                'species' => 'Anjing',
                'gender' => 'Jantan',
                'breed' => 'Golden Retriever',
                'age' => '4 tahun',
                'weight' => '28 kg',
                'hotel_size' => 'Large (> 10 kg)',
                'notes' => null,
                'reservations_count' => 1,
                'reports_count' => 0,
                'photo' => null,
            ],
        ];
    }

    public function index(): View
    {
        return view('user.pets.index', [
            'pageTitle' => 'Anabul Saya',
            'currentDate' => 'Sabtu, 5 Desember 2026',
            'unreadNotifications' => 1,
            'pets' => $this->dummyPets(),
            'openCreateModal' => false,
        ]);
    }

    public function create(): View
    {
        return view('user.pets.index', [
            'pageTitle' => 'Tambah Anabul',
            'currentDate' => 'Sabtu, 5 Desember 2026',
            'unreadNotifications' => 1,
            'pets' => $this->dummyPets(),
            'openCreateModal' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('pets.index')
            ->with('status', 'Data anabul "' . ($request->input('name') ?: 'Anabul baru') . '" berhasil disimpan (mode slicing).');
    }

    public function update(Request $request, int $pet): RedirectResponse
    {
        return redirect()->route('pets.index')
            ->with('status', 'Perubahan data anabul berhasil disimpan (mode slicing).');
    }

    public function destroy(int $pet): RedirectResponse
    {
        return back()->with('status', 'Data anabul berhasil dihapus (mode slicing).');
    }
}