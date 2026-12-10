<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PengaturanController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $setting = Setting::current();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $setting,
            ]);
        }

        return view('admin.pengaturan', [
            'setting' => $setting,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'shop_address' => ['required', 'string', 'max:255'],
            'shop_phone' => ['required', 'string', 'max:50'],
            'shop_email' => ['required', 'email', 'max:255'],
            'weekday_open' => ['required', 'string', 'max:20'],
            'weekday_close' => ['required', 'string', 'max:20'],
            'weekday_last_grooming' => ['required', 'string', 'max:20'],
            'sunday_open' => ['required', 'string', 'max:20'],
            'sunday_close' => ['required', 'string', 'max:20'],
            'sunday_last_grooming' => ['required', 'string', 'max:20'],
        ], [
            'shop_name.required' => 'Nama toko wajib diisi.',
            'shop_address.required' => 'Alamat toko wajib diisi.',
            'shop_phone.required' => 'Nomor telepon wajib diisi.',
            'shop_email.required' => 'Email toko wajib diisi.',
            'shop_email.email' => 'Format email toko tidak valid.',
        ]);

        $setting = Setting::current();
        $setting->update($validated);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Profil toko berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Profil toko berhasil diperbarui.');
    }

    public function updatePayment(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'dp_deadline' => ['required', 'string', 'max:255'],
            'bank_account' => ['required', 'string', 'max:255'],
            'automatic_cancellation' => ['nullable', 'boolean'],
        ], [
            'dp_deadline.required' => 'Batas waktu bayar wajib diisi.',
            'bank_account.required' => 'Rekening tujuan wajib diisi.',
        ]);

        $setting = Setting::current();
        $setting->update([
            'dp_deadline' => $validated['dp_deadline'],
            'bank_account' => $validated['bank_account'],
            'automatic_cancellation' => $request->boolean('automatic_cancellation'),
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Pengaturan pembayaran DP berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan pembayaran DP berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $admin = $request->user() ?? User::firstOrCreate(
            ['email' => 'julio@hugopetshop.id'],
            [
                'name' => 'Julio Adinugroho',
                'password' => Hash::make('password'),
            ]
        );

        if (! Hash::check($validated['current_password'], $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password lama tidak sesuai.',
            ]);
        }

        $admin->update([
            'password' => Hash::make($validated['password']),
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Password admin berhasil diperbarui.',
            ]);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Password admin berhasil diperbarui.');
    }
}