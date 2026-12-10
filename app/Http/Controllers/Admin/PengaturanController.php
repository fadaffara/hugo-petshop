<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('admin.pengaturan', [
            'shopProfile' => [
                'name' => 'Hugo Petshop',
                'address' => 'Jl. Perintis Kemerdekaan No. 45, Purwokerto',
                'phone' => '0812-3456-7890',
                'email' => 'halo@hugopetshop.id',
                'openingHours' => 'Senin - Minggu · 08.00 - 20.00',
            ],
            'dpPayment' => [
                'deadline' => '2 jam setelah reservasi',
                'bankAccount' => 'BCA · 1234 5678 90 · a.n. Julio Adinugroho',
                'automaticCancellation' => true,
            ],
            'notifications' => [
                [
                    'label' => 'Reservasi baru',
                    'description' => 'Kirim email ke admin saat ada reservasi masuk',
                    'enabled' => true,
                ],
                [
                    'label' => 'Bukti DP diupload',
                    'description' => 'Perlu diverifikasi',
                    'enabled' => true,
                ],
                [
                    'label' => 'Reservasi dibatalkan',
                    'description' => null,
                    'enabled' => false,
                ],
                [
                    'label' => 'Ringkasan harian',
                    'description' => null,
                    'enabled' => false,
                ],
            ],
            'adminEmail' => 'julio@hugopetshop.id',
        ]);
    }
}
