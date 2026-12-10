<?php

namespace Database\Seeders;

use App\Models\Gallery;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'Perawatan grooming',
                'category' => 'grooming',
                'image' => 'images/landing/gallery-cover.png',
                'alt' => 'Anjing kecil saat menjalani perawatan grooming',
                'visible' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Area grooming',
                'category' => 'grooming',
                'image' => 'images/landing/gallery-grooming-2.png',
                'alt' => 'Anjing menjalani perawatan di area grooming',
                'visible' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Ruang grooming Hugo',
                'category' => 'grooming',
                'image' => 'images/landing/gallery-grooming-3.png',
                'alt' => 'Kucing di area grooming Hugo Petshop',
                'visible' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Istirahat di Pet Hotel',
                'category' => 'pet-hotel',
                'image' => 'images/landing/gallery-pet-hotel-1.png',
                'alt' => 'Anjing beristirahat di fasilitas Pet Hotel',
                'visible' => true,
                'sort_order' => 4,
            ],
            [
                'title' => 'Area nyaman Pet Hotel',
                'category' => 'pet-hotel',
                'image' => 'images/landing/gallery-pet-hotel-2.png',
                'alt' => 'Kucing beristirahat di fasilitas Pet Hotel',
                'visible' => true,
                'sort_order' => 5,
            ],
            [
                'title' => 'Tampak depan toko',
                'category' => 'toko',
                'image' => 'images/landing/gallery-toko-1.png',
                'alt' => 'Tampak depan toko Hugo Petshop',
                'visible' => true,
                'sort_order' => 6,
            ],
            [
                'title' => 'Produk dan perlengkapan',
                'category' => 'toko',
                'image' => 'images/landing/gallery-toko-2.png',
                'alt' => 'Rak pakan dan perlengkapan hewan di Hugo Petshop',
                'visible' => true,
                'sort_order' => 7,
            ],
        ];

        foreach ($items as $item) {
            Gallery::updateOrCreate(
                ['image' => $item['image']],
                $item
            );
        }
    }
}