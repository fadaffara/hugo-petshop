<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class GaleriController extends Controller
{
    public function index(): View
    {
        $galleries = collect([
            [
                'id' => 'grooming-1',
                'title' => 'Perawatan grooming',
                'category' => 'grooming',
                'categoryLabel' => 'Grooming',
                'image' => 'images/landing/gallery-cover.png',
                'alt' => 'Anjing kecil saat menjalani perawatan grooming',
                'visible' => true,
            ],
            [
                'id' => 'grooming-2',
                'title' => 'Area grooming',
                'category' => 'grooming',
                'categoryLabel' => 'Grooming',
                'image' => 'images/landing/gallery-grooming-2.png',
                'alt' => 'Anjing menjalani perawatan di area grooming',
                'visible' => true,
            ],
            [
                'id' => 'grooming-3',
                'title' => 'Ruang grooming Hugo',
                'category' => 'grooming',
                'categoryLabel' => 'Grooming',
                'image' => 'images/landing/gallery-grooming-3.png',
                'alt' => 'Kucing di area grooming Hugo Petshop',
                'visible' => true,
            ],
            [
                'id' => 'pet-hotel-1',
                'title' => 'Istirahat di Pet Hotel',
                'category' => 'pet-hotel',
                'categoryLabel' => 'Pet Hotel',
                'image' => 'images/landing/gallery-pet-hotel-1.png',
                'alt' => 'Anjing beristirahat di fasilitas Pet Hotel',
                'visible' => true,
            ],
            [
                'id' => 'pet-hotel-2',
                'title' => 'Area nyaman Pet Hotel',
                'category' => 'pet-hotel',
                'categoryLabel' => 'Pet Hotel',
                'image' => 'images/landing/gallery-pet-hotel-2.png',
                'alt' => 'Kucing beristirahat di fasilitas Pet Hotel',
                'visible' => true,
            ],
            [
                'id' => 'toko-1',
                'title' => 'Tampak depan toko',
                'category' => 'toko',
                'categoryLabel' => 'Area toko',
                'image' => 'images/landing/gallery-toko-1.png',
                'alt' => 'Tampak depan toko Hugo Petshop',
                'visible' => true,
            ],
            [
                'id' => 'toko-2',
                'title' => 'Produk dan perlengkapan',
                'category' => 'toko',
                'categoryLabel' => 'Area toko',
                'image' => 'images/landing/gallery-toko-2.png',
                'alt' => 'Rak pakan dan perlengkapan hewan di Hugo Petshop',
                'visible' => true,
            ],
        ]);

        return view('admin.galeri', [
            'galleries' => $galleries,
        ]);
    }
}
