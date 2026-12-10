<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login', [
            'pageTitle' => 'Masuk',
        ]);
    }

    public function login(): RedirectResponse
    {
        // Mode slicing UI: belum terhubung ke database
        return back()->with('status', 'Simulasi login berhasil (mode slicing).');
    }

    public function logout(): RedirectResponse
    {
        return redirect()->route('login');
    }
}