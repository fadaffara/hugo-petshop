<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'name',
        'category',
        'target_pet',
        'price',
        'dp_amount',
        'duration_note',
        'price_cat',
        'price_dog_small',
        'price_dog_medium',
        'price_dog_large',
        'features',
        'photo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'dp_amount' => 'integer',
            'price_cat' => 'integer',
            'price_dog_small' => 'integer',
            'price_dog_medium' => 'integer',
            'price_dog_large' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
