<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'species',
        'gender',
        'breed',
        'age',
        'age_years',
        'age_months',
        'weight_kg',
        'hotel_size',
        'photo_path',
        'notes',
    ];

    protected $appends = ['age', 'weight'];

    protected function casts(): array
    {
        return [
            'age_years' => 'integer',
            'weight_kg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * @return HasMany<HealthReport, $this>
     */
    public function healthReports(): HasMany
    {
        return $this->hasMany(HealthReport::class);
    }

    public function getAgeAttribute(): string
    {
        return $this->age_years.' tahun';
    }

    public function getWeightAttribute(): string
    {
        $formatted = rtrim(rtrim(number_format((float) $this->weight_kg, 2, ',', '.'), '0'), ',');

        return $formatted.' kg';
    }

    public static function resolveHotelSize(string $species, float $weight): string
    {
        if (strtolower(trim($species)) === 'kucing') {
            return 'Kucing';
        }

        if ($weight < 4) {
            return 'Small (< 4 kg)';
        }

        if ($weight <= 10) {
            return 'Medium (4–10 kg)';
        }

        return 'Large (> 10 kg)';
    }
}
