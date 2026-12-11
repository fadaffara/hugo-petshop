<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'shop_name',
        'shop_address',
        'shop_phone',
        'shop_email',
        'weekday_open',
        'weekday_close',
        'weekday_last_grooming',
        'sunday_open',
        'sunday_close',
        'sunday_last_grooming',
        'dp_deadline',
        'bank_account',
        'qris_image',
        'automatic_cancellation',
    ];

    protected function casts(): array
    {
        return [
            'automatic_cancellation' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'shop_name' => 'Hugo Petshop',
            'shop_address' => 'Jl. Perintis Kemerdekaan No. 45, Purwokerto',
            'shop_phone' => '0812-3456-7890',
            'shop_email' => 'halo@hugopetshop.id',
            'weekday_open' => '09.00',
            'weekday_close' => '20.00',
            'weekday_last_grooming' => '18.00',
            'sunday_open' => '09.00',
            'sunday_close' => '17.00',
            'sunday_last_grooming' => '15.00',
            'dp_deadline' => '1 jam setelah reservasi',
            'bank_account' => 'BCA · 1234 5678 90 · a.n. Julio Adinugroho',
            'qris_image' => null,
            'automatic_cancellation' => true,
        ]);
    }
}