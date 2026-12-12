<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGaleriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
    }

    public function test_admin_gallery_page_can_be_rendered(): void
    {
        Gallery::create([
            'title' => 'Area grooming',
            'category' => 'grooming',
            'image' => 'images/landing/gallery-grooming-2.png',
            'alt' => 'Area grooming',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('admin.galeri.index'));

        $response->assertOk();
        $response->assertSee('Galeri Fasilitas');
        $response->assertSee('Area grooming');
    }

    public function test_admin_can_upload_photos_and_visible_photos_appear_on_landing_page(): void
    {
        Storage::fake('public');

        $response = $this->postJson(route('admin.galeri.store'), [
            'photos' => [
                UploadedFile::fake()->image('grooming-baru.jpg'),
            ],
            'title' => 'Ruang mandi hangat',
            'category' => 'grooming',
            'visible' => '1',
        ]);

        $response->assertCreated();

        $gallery = Gallery::firstWhere('title', 'Ruang mandi hangat');
        $this->assertNotNull($gallery);
        $this->assertTrue(Storage::disk('public')->exists(str_replace('storage/', '', $gallery->image)));

        $landingResponse = $this->get('/');
        $landingResponse->assertOk();
        $landingResponse->assertSee('Ruang mandi hangat');
    }

    public function test_admin_can_toggle_visibility_and_hide_photo_from_landing_page(): void
    {
        $gallery = Gallery::create([
            'title' => 'Kamar VIP kucing',
            'category' => 'pet-hotel',
            'image' => 'images/landing/gallery-pet-hotel-2.png',
            'alt' => 'Kamar VIP kucing',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $this->patchJson(route('admin.galeri.visibility', $gallery))
            ->assertOk()
            ->assertJson(['visible' => false]);

        $this->assertFalse($gallery->fresh()->visible);

        $landingResponse = $this->get('/');
        $landingResponse->assertOk();
        $landingResponse->assertDontSee('Kamar VIP kucing');
    }

    public function test_admin_can_update_gallery_item_and_replace_photo(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->image('lama.jpg')->store('galleries', 'public');

        $gallery = Gallery::create([
            'title' => 'Judul lama',
            'category' => 'toko',
            'image' => 'storage/'.$oldPath,
            'alt' => 'Judul lama',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $response = $this->putJson(route('admin.galeri.update', $gallery), [
            'title' => 'Etalase makanan anjing',
            'category' => 'toko',
            'visible' => '1',
            'photo' => UploadedFile::fake()->image('baru.png'),
        ]);

        $response->assertOk()
            ->assertJson([
                'title' => 'Etalase makanan anjing',
                'category' => 'toko',
                'visible' => true,
            ]);

        $gallery->refresh();
        $this->assertSame('Etalase makanan anjing', $gallery->title);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertTrue(Storage::disk('public')->exists(str_replace('storage/', '', $gallery->image)));
    }

    public function test_admin_can_delete_gallery_item(): void
    {
        Storage::fake('public');
        $storedPath = UploadedFile::fake()->image('hapus.jpg')->store('galleries', 'public');

        $gallery = Gallery::create([
            'title' => 'Foto sementara',
            'category' => 'grooming',
            'image' => 'storage/'.$storedPath,
            'alt' => 'Foto sementara',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $this->deleteJson(route('admin.galeri.destroy', $gallery))
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('galleries', ['id' => $gallery->id]);
        $this->assertFalse(Storage::disk('public')->exists($storedPath));
    }
}
