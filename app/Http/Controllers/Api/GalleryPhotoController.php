<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ProcessesImages;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\GalleryPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryPhotoController extends Controller
{
    use ProcessesImages;

    public function index()
    {
        $photos = GalleryPhoto::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (GalleryPhoto $photo) => [
                'id' => $photo->id,
                'album' => $photo->album,
                'caption' => $photo->caption ?? $photo->album,
                'url' => Storage::url($photo->path),
                'thumb' => Storage::url($photo->thumb_path ?? $photo->path),
            ]);

        return response()->json($photos);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'album' => 'required|string|max:100',
            'caption' => 'nullable|string|max:255',
            'photos' => 'required|array|min:1|max:20',
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:2560|dimensions:max_width=5000,max_height=5000',
        ]);

        $album = trim($validated['album']);
        $caption = trim($validated['caption'] ?? '') ?: $album;

        $created = collect($validated['photos'])->map(function ($file) use ($album, $caption) {
            $stored = $this->storeProcessedImage($file, 'galeri');

            return GalleryPhoto::create([
                'album' => $album,
                'caption' => $caption,
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
            ]);
        });

        ActivityLog::record('gallery_add', "Menambah {$created->count()} foto ke album galeri: {$album}");

        return response()->json(['created' => $created->count(), 'album' => $album], 201);
    }

    public function destroy(GalleryPhoto $galleryPhoto)
    {
        $this->deleteStoredImage($galleryPhoto->path, $galleryPhoto->thumb_path);
        $album = $galleryPhoto->album;
        $galleryPhoto->delete();

        ActivityLog::record('gallery_delete', "Menghapus foto dari album galeri: {$album}");

        return response()->json(['deleted' => true]);
    }
}
