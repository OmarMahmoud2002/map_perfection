<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicMapController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $map = $this->resolvePublishedMap($slug);

        return response()->json([
            'data' => [
                'id' => $map->id,
                'title' => $map->title,
                'slug' => $map->slug,
                'image_url' => $map->image_path ? asset('storage/'.$map->image_path) : null,
                'image_width' => $map->image_width,
                'image_height' => $map->image_height,
                'zones_count' => $map->zones()->count(),
            ],
        ]);
    }

    public function zones(string $slug): JsonResponse
    {
        $map = $this->resolvePublishedMap($slug);

        $zones = $map->zones()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $zones->map(fn (Zone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type,
                'description' => $zone->description,
                'polygon_json' => $zone->polygon_json,
                'sort_order' => $zone->sort_order,
            ]),
        ]);
    }

    public function search(Request $request, string $slug): JsonResponse
    {
        $map = $this->resolvePublishedMap($slug);

        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
        ]);

        $query = trim($validated['q']);

        if ($query === '') {
            return response()->json([
                'data' => [],
            ]);
        }

        $zones = $map->zones()
            ->where(function ($builder) use ($query) {
                $builder
                    ->where('name', 'like', '%'.$query.'%')
                    ->orWhere('type', 'like', '%'.$query.'%');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $zones->map(fn (Zone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type,
                'description' => $zone->description,
                'polygon_json' => $zone->polygon_json,
                'sort_order' => $zone->sort_order,
            ]),
        ]);
    }

    private function resolvePublishedMap(string $slug): Map
    {
        return Map::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();
    }
}
