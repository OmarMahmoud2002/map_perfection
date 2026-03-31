<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Map;
use Illuminate\View\View;

class PublicMapPageController extends Controller
{
    public function home(): View
    {
        $publishedMaps = Map::query()
            ->where('is_published', true)
            ->withCount('zones')
            ->latest('id')
            ->get();

        return view('home', [
            'publishedMaps' => $publishedMaps,
        ]);
    }

    public function show(string $slug): View
    {
        $map = Map::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $zones = $map->zones()->orderBy('sort_order')->orderBy('id')->get();
        $zonesPayload = $zones->map(function ($zone): array {
            return [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type,
                'description' => $zone->description,
                'color' => $zone->color,
                'polygon_json' => $zone->polygon_json,
            ];
        })->values();

        return view('public.map-show', [
            'map' => $map,
            'zones' => $zones,
            'zonesPayload' => $zonesPayload,
        ]);
    }
}
