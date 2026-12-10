<?php

test('admin galeri page returns 200 with all category filters', function () {
    $response = $this->get(route('admin.galeri.index'));

    $response
        ->assertOk()
        ->assertSee('Galeri Fasilitas')
        ->assertSee('Semua')
        ->assertSee('Grooming')
        ->assertSee('Pet Hotel')
        ->assertSee('Area toko')
        ->assertSee('Semua · 7')
        ->assertSee('Grooming · 3')
        ->assertSee('Pet Hotel · 2')
        ->assertSee('Area toko · 2');
});

test('admin galeri page renders the seven landing facility photos', function () {
    $response = $this->get(route('admin.galeri.index'));

    $response
        ->assertOk()
        ->assertSee('gallery-cover.png')
        ->assertSee('gallery-grooming-2.png')
        ->assertSee('gallery-grooming-3.png')
        ->assertSee('gallery-pet-hotel-1.png')
        ->assertSee('gallery-pet-hotel-2.png')
        ->assertSee('gallery-toko-1.png')
        ->assertSee('gallery-toko-2.png');

    expect(substr_count($response->getContent(), 'data-gallery-card='))->toBe(7);
});

test('admin galeri page renders the upload photo dialog and its controls', function () {
    $this->get(route('admin.galeri.index'))
        ->assertOk()
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Seret foto ke sini atau klik untuk pilih file')
        ->assertSee('accept=".jpg,.jpeg,.png,image/jpeg,image/png"', false)
        ->assertSee('multiple', false)
        ->assertSee('Judul / keterangan')
        ->assertSee('Grooming')
        ->assertSee('Pet Hotel')
        ->assertSee('Area toko')
        ->assertSee('Tampilkan di landing page')
        ->assertSee('Batal')
        ->assertSee('Upload foto');
});

test('admin galeri page renders edit and delete controls and dialogs for each photo', function () {
    $response = $this->get(route('admin.galeri.index'));

    $response
        ->assertOk()
        ->assertSee('data-gallery-edit-open', false)
        ->assertSee('data-gallery-delete-open', false)
        ->assertSee('Edit foto fasilitas')
        ->assertSee('data-gallery-edit-replacement', false)
        ->assertSee('Hapus foto fasilitas?')
        ->assertSee('data-gallery-delete-confirm', false)
        ->assertSee('Hapus foto');

    expect(substr_count($response->getContent(), 'data-gallery-edit-open'))->toBe(7)
        ->and(substr_count($response->getContent(), 'data-gallery-delete-open'))->toBe(7);
});

test('admin galeri page omits card reorder UI and starts upload with no selected files', function () {
    $response = $this->get(route('admin.galeri.index'));

    $response
        ->assertOk()
        ->assertDontSee('draggable="true"', false)
        ->assertDontSee('data-gallery-drag-handle', false)
        ->assertDontSee('Seret untuk mengubah urutan')
        ->assertDontSee('grooming-room-01.jpg')
        ->assertDontSee('meja-grooming.jpg')
        ->assertDontSee('data-gallery-upload-sample', false)
        ->assertSee('data-gallery-upload-selected aria-labelledby="gallery-upload-selected-title" hidden', false)
        ->assertSee('Foto dipilih · 0');
});
