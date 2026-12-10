<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GaleriController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $galleries = Gallery::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $galleries->map(fn (Gallery $gallery) => [
                    'id' => $gallery->id,
                    'title' => $gallery->title,
                    'category' => $gallery->category,
                    'categoryLabel' => $gallery->category_label,
                    'imageUrl' => asset($gallery->image),
                    'alt' => $gallery->alt ?? $gallery->title,
                    'visible' => $gallery->visible,
                    'sort_order' => $gallery->sort_order,
                ]),
            ]);
        }

        return view('admin.galeri', [
            'galleries' => $galleries,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Gallery::CATEGORIES))],
            'visible' => ['nullable', 'boolean'],
        ], [
            'photos.required' => 'Pilih minimal satu foto untuk diupload.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Gunakan format JPG atau PNG.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'category.in' => 'Kategori foto tidak valid.',
        ]);

        $photos = $request->file('photos', []);
        $baseTitle = trim((string) ($validated['title'] ?? ''));
        $visible = $request->boolean('visible', true);
        $nextSortOrder = (int) Gallery::max('sort_order') + 1;

        foreach ($photos as $index => $file) {
            if ($baseTitle !== '') {
                $title = count($photos) > 1
                    ? "{$baseTitle} (" . ($index + 1) . ')'
                    : $baseTitle;
            } else {
                $rawName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $cleanName = Str::of($rawName)->replace(['-', '_'], ' ')->trim()->ucfirst()->toString();
                $title = $cleanName !== '' ? $cleanName : Gallery::CATEGORIES[$validated['category']];
            }

            $storedPath = $file->store('galleries', 'public');

            Gallery::create([
                'title' => $title,
                'category' => $validated['category'],
                'image' => 'storage/' . $storedPath,
                'alt' => $title,
                'visible' => $visible,
                'sort_order' => $nextSortOrder + $index,
            ]);
        }

        return response()->json([
            'message' => 'Foto berhasil diupload.',
        ], 201);
    }

    public function update(Request $request, Gallery $gallery): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Gallery::CATEGORIES))],
            'visible' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'title.required' => 'Masukkan judul atau keterangan foto.',
            'category.in' => 'Kategori foto tidak valid.',
            'photo.image' => 'File pengganti harus berupa gambar.',
            'photo.mimes' => 'Gunakan format JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('photo')) {
            $this->deleteStoredFile($gallery->image);
            $storedPath = $request->file('photo')->store('galleries', 'public');
            $gallery->image = 'storage/' . $storedPath;
        }

        $gallery->title = $validated['title'];
        $gallery->alt = $validated['title'];
        $gallery->category = $validated['category'];
        $gallery->visible = $request->boolean('visible');
        $gallery->save();

        return response()->json([
            'id' => $gallery->id,
            'title' => $gallery->title,
            'category' => $gallery->category,
            'categoryLabel' => $gallery->category_label,
            'imageUrl' => asset($gallery->image),
            'alt' => $gallery->alt ?? $gallery->title,
            'visible' => $gallery->visible,
        ]);
    }

    public function toggleVisibility(Gallery $gallery): JsonResponse
    {
        $gallery->visible = ! $gallery->visible;
        $gallery->save();

        return response()->json([
            'id' => $gallery->id,
            'visible' => $gallery->visible,
        ]);
    }

    public function destroy(Gallery $gallery): JsonResponse
    {
        $this->deleteStoredFile($gallery->image);
        $gallery->delete();

        return response()->json([
            'deleted' => true,
        ]);
    }

    private function deleteStoredFile(string $imagePath): void
    {
        if (str_starts_with($imagePath, 'storage/')) {
            Storage::disk('public')->delete(Str::after($imagePath, 'storage/'));
        }
    }
}