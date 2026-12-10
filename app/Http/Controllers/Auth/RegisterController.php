<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(): View
    {
        return view('auth.register', [
            'pageTitle' => 'Buat Akun',
        ]);
    }

    public function register(): RedirectResponse
    {
        // Mode slicing UI: nanti diarahkan ke Langkah 2 (Data Anabul)
        return back()->with('status', 'Simulasi daftar akun berhasil (mode slicing).');
    }
}