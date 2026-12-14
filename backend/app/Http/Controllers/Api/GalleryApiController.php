<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\Gallery;
use Illuminate\Http\Request;

class GalleryApiController extends Controller
{
    public function index(Request $request)
    {
        $cabinet = Cabinet::active();

        $query = Gallery::with(['division', 'event', 'cabinet'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('event_date')
            ->orderByDesc('id');

        if ($request->filled('category') && $request->string('category')->toString() !== 'Semua') {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('division_id')) {
            $query->where('division_id', (int) $request->input('division_id'));
        }

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->input('search')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        $albums = $query->get();

        $allPublished = Gallery::where('is_published', true)
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->get();
        $categories = $allPublished->pluck('category')->filter()->unique()->values()->all();
        $totalPhotos = $allPublished->sum(fn (Gallery $g) => count($g->allPhotos()));

        return response()->json([
            'cabinet' => $cabinet ? [
                'id' => $cabinet->id,
                'name' => $cabinet->name,
                'start_date' => $cabinet->start_date->toDateString(),
                'end_date' => $cabinet->end_date->toDateString(),
            ] : null,
            'stats' => [
                'total_albums' => $allPublished->count(),
                'total_photos' => $totalPhotos,
            ],
            'categories' => $categories,
            'galleries' => $albums->map(fn (Gallery $g) => $this->serializeGallery($g))->values(),
        ]);
    }

    public function show(string $slug)
    {
        $gallery = Gallery::with(['division', 'event', 'cabinet'])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $related = Gallery::with(['division'])
            ->where('is_published', true)
            ->where('id', '!=', $gallery->id)
            ->orderByDesc('event_date')
            ->limit(3)
            ->get()
            ->map(fn (Gallery $g) => $this->serializeGallery($g))
            ->values();

        return response()->json([
            'gallery' => $this->serializeGallery($gallery, includeAllPhotos: true),
            'related' => $related,
        ]);
    }

    protected function serializeGallery(Gallery $g, bool $includeAllPhotos = false): array
    {
        $photos = $g->allPhotos();

        return [
            'id' => $g->id,
            'title' => $g->title,
            'slug' => $g->slug,
            'category' => $g->category,
            'description' => $g->description,
            'event_date' => $g->event_date?->toDateString(),
            'event_date_label' => $g->event_date?->translatedFormat('d F Y'),
            'location' => $g->location,
            'cover_image' => $g->cover_image,
            'photos_count' => count($photos),
            'photos' => $includeAllPhotos ? $photos : array_slice($photos, 0, 4),
            'google_drive_url' => $g->google_drive_url,
            'photographer' => $g->photographer ?: 'Biro Media Informasi HIMADIRA',
            'is_featured' => (bool) $g->is_featured,
            'division_name' => $g->division?->name,
            'division_code' => $g->division?->code,
            'event_title' => $g->event?->title,
            'event_slug' => $g->event?->slug,
            'cabinet_name' => $g->cabinet?->name,
        ];
    }
}
