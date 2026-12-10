<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'grooming' => 'Grooming',
        'pet-hotel' => 'Pet Hotel',
        'toko' => 'Area toko',
    ];

    protected $fillable = [
        'title',
        'category',
        'image',
        'alt',
        'visible',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}