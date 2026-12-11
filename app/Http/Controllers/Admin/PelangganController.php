<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $hasRoleColumn = Schema::hasColumn('users', 'role');
        $hasPhoneColumn = Schema::hasColumn('users', 'phone');
        $hasPetUserId = Schema::hasColumn('pets', 'user_id');

        $baseQuery = User::query();
        if ($hasRoleColumn) {
            $baseQuery->where('role', 'user');
        }

        $totalPelanggan = (clone $baseQuery)->count();
        $pelangganBaruBulanIni = (clone $baseQuery)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        $totalAnabul = $hasPetUserId
            ? Pet::query()->whereNotNull('user_id')->count()
            : Pet::query()->count();

        $customersQuery = clone $baseQuery;

        if ($search !== '') {
            $customersQuery->where(function ($query) use ($search, $hasPhoneColumn) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");

                if ($hasPhoneColumn) {
                    $query->orWhere('phone', 'like', "%{$search}%");
                }
            });
        }

        $customers = $customersQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $petsByUser = collect();
        if ($hasPetUserId && $customers->isNotEmpty()) {
            $petsByUser = Pet::query()
                ->whereIn('user_id', $customers->pluck('id'))
                ->latest()
                ->get()
                ->groupBy('user_id');
        }

        $customers->getCollection()->transform(function (User $customer) use ($petsByUser): User {
            /** @var Collection<int, Pet> $customerPets */
            $customerPets = $petsByUser->get($customer->id, collect());
            $customer->setRelation('pets', $customerPets);

            return $customer;
        });

        return view('admin.pelanggan', [
            'pageTitle' => 'Data Pelanggan',
            'customers' => $customers,
            'search' => $search,
            'totalPelanggan' => $totalPelanggan,
            'totalAnabul' => $totalAnabul,
            'pelangganBaruBulanIni' => $pelangganBaruBulanIni,
        ]);
    }
}