<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Map;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminMapController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $maps = Map::query()
            ->where('created_by', $request->user()->id)
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $maps->map(fn (Map $map) => $this->serializeMap($map)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var UploadedFile $image */
        $image = $validated['image'];
        [$width, $height] = $this->resolveImageDimensions($image);

        $path = $image->store('maps', 'public');
        $slug = $this->generateUniqueSlug($validated['title']);

        $map = Map::query()->create([
            'title' => $validated['title'],
            'slug' => $slug,
            'image_path' => $path,
            'image_width' => $width,
            'image_height' => $height,
            'is_published' => false,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'data' => $this->serializeMap($map),
        ], 201);
    }

    public function show(Request $request, Map $map): JsonResponse
    {
        $this->ensureOwner($request, $map);

        return response()->json([
            'data' => $this->serializeMap($map),
        ]);
    }

    public function update(Request $request, Map $map): JsonResponse
    {
        $this->ensureOwner($request, $map);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'image' => ['sometimes', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (array_key_exists('title', $validated)) {
            $map->title = $validated['title'];
        }

        if (array_key_exists('image', $validated)) {
            /** @var UploadedFile $newImage */
            $newImage = $validated['image'];
            [$width, $height] = $this->resolveImageDimensions($newImage);

            $newPath = $newImage->store('maps', 'public');

            if (! empty($map->image_path)) {
                Storage::disk('public')->delete($map->image_path);
            }

            $map->image_path = $newPath;
            $map->image_width = $width;
            $map->image_height = $height;
        }

        $map->save();

        return response()->json([
            'data' => $this->serializeMap($map),
        ]);
    }

    public function destroy(Request $request, Map $map): JsonResponse
    {
        $this->ensureOwner($request, $map);

        if (! empty($map->image_path)) {
            Storage::disk('public')->delete($map->image_path);
        }

        $map->delete();

        return response()->json([
            'data' => [
                'message' => 'Map deleted successfully.',
            ],
        ]);
    }

    public function publish(Request $request, Map $map): JsonResponse
    {
        $this->ensureOwner($request, $map);

        $validated = $request->validate([
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $map->is_published = $validated['is_published'] ?? true;
        $map->save();

        return response()->json([
            'data' => $this->serializeMap($map),
        ]);
    }

    private function ensureOwner(Request $request, Map $map): void
    {
        abort_unless($map->created_by === $request->user()->id, 403);
    }

    /**
     * @return array{0:int,1:int}
     */
    private function resolveImageDimensions(UploadedFile $image): array
    {
        $imageInfo = getimagesize($image->getRealPath());

        abort_if($imageInfo === false, 422, 'Invalid image file.');

        return [(int) $imageInfo[0], (int) $imageInfo[1]];
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slugBase = $base !== '' ? $base : Str::lower(Str::random(8));
        $slug = $slugBase;
        $suffix = 1;

        while (Map::query()->where('slug', $slug)->exists()) {
            $slug = sprintf('%s-%d', $slugBase, $suffix);
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMap(Map $map): array
    {
        $imageUrl = $map->image_path ? asset('storage/'.$map->image_path) : null;

        return [
            'id' => $map->id,
            'title' => $map->title,
            'slug' => $map->slug,
            'image_path' => $map->image_path,
            'image_url' => $imageUrl,
            'image_width' => $map->image_width,
            'image_height' => $map->image_height,
            'is_published' => $map->is_published,
            'public_url' => sprintf('%s/map/%s', rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/'), $map->slug),
            'created_at' => optional($map->created_at)->toISOString(),
            'updated_at' => optional($map->updated_at)->toISOString(),
        ];
    }
}
