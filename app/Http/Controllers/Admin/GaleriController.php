<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GaleriController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $allGalleries = Gallery::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'success',
                'message' => 'Daftar galeri fasilitas berhasil diambil.',
                'data' => $allGalleries->map(fn (Gallery $gallery) => $this->apiPayload($gallery)),
            ]);
        }

        $selectedCategory = $request->query('category', 'all');
        $galleries = $selectedCategory === 'all'
            ? $allGalleries
            : $allGalleries->where('category', $selectedCategory)->values();

        return view('admin.galeri', [
            'galleries' => $galleries,
            'allGalleries' => $allGalleries,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    /**
     * Detail satu foto galeri fasilitas (REST API GET).
     */
    public function show(Gallery $gallery): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Detail galeri fasilitas berhasil diambil.',
            'data' => $this->apiPayload($gallery),
        ]);
    }

    public function create(): View
    {
        return view('admin.galeri-create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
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
                    ? "{$baseTitle} (".($index + 1).')'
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
                'image' => 'storage/'.$storedPath,
                'alt' => $title,
                'visible' => $visible,
                'sort_order' => $nextSortOrder + $index,
            ]);
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Foto berhasil diupload.',
            ], 201);
        }

        return redirect()
            ->route('admin.galeri.index')
            ->with('success', 'Foto berhasil diupload.');
    }

    public function edit(Gallery $gallery): View
    {
        return view('admin.galeri-edit', [
            'gallery' => $gallery,
        ]);
    }

    public function update(Request $request, Gallery $gallery): RedirectResponse|JsonResponse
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
            $gallery->image = 'storage/'.$storedPath;
        }

        $gallery->title = $validated['title'];
        $gallery->alt = $validated['title'];
        $gallery->category = $validated['category'];
        $gallery->visible = $request->boolean('visible');
        $gallery->save();

        if ($request->wantsJson() || $request->is('api/*')) {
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

        return redirect()
            ->route('admin.galeri.index')
            ->with('success', 'Data foto berhasil diperbarui.');
    }

    public function toggleVisibility(Request $request, Gallery $gallery): RedirectResponse|JsonResponse
    {
        $gallery->visible = ! $gallery->visible;
        $gallery->save();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'id' => $gallery->id,
                'visible' => $gallery->visible,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Status tampil foto berhasil diubah.');
    }

    public function destroy(Request $request, Gallery $gallery): RedirectResponse|JsonResponse
    {
        $this->deleteStoredFile($gallery->image);
        $gallery->delete();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'deleted' => true,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Foto berhasil dihapus.');
    }

    private function deleteStoredFile(string $imagePath): void
    {
        if (str_starts_with($imagePath, 'storage/')) {
            Storage::disk('public')->delete(Str::after($imagePath, 'storage/'));
        }
    }

    /**
     * @return array{id: int, title: string, category: string, categoryLabel: string, imageUrl: string, alt: string, visible: bool, sort_order: int}
     */
    private function apiPayload(Gallery $gallery): array
    {
        return [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'category' => $gallery->category,
            'categoryLabel' => $gallery->category_label,
            'imageUrl' => asset($gallery->image),
            'alt' => $gallery->alt ?? $gallery->title,
            'visible' => (bool) $gallery->visible,
            'sort_order' => (int) $gallery->sort_order,
        ];
    }
}
