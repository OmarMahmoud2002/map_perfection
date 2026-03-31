<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminMapPageController extends Controller
{
    public function index(Request $request): View
    {
        $maps = Map::query()
            ->where('created_by', $request->user()->id)
            ->withCount('zones')
            ->latest('id')
            ->get();

        return view('admin.maps.index', [
            'maps' => $maps,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var UploadedFile $image */
        $image = $validated['image'];
        [$width, $height] = $this->resolveImageDimensions($image);

        $path = $image->store('maps', 'public');

        Map::query()->create([
            'title' => $validated['title'],
            'slug' => $this->generateUniqueSlug($validated['title']),
            'image_path' => $path,
            'image_width' => $width,
            'image_height' => $height,
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.maps.index')->with('success', 'تم إنشاء الخريطة بنجاح.');
    }

    public function update(Request $request, Map $map): RedirectResponse
    {
        $this->ensureOwner($request, $map);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $map->title = $validated['title'];
        $map->save();

        return redirect()->route('admin.maps.index')->with('success', 'تم تحديث اسم الخريطة.');
    }

    public function destroy(Request $request, Map $map): RedirectResponse
    {
        $this->ensureOwner($request, $map);

        if (! empty($map->image_path)) {
            Storage::disk('public')->delete($map->image_path);
        }

        $map->delete();

        return redirect()->route('admin.maps.index')->with('success', 'تم حذف الخريطة.');
    }

    public function publish(Request $request, Map $map): RedirectResponse
    {
        $this->ensureOwner($request, $map);

        $map->is_published = ! $map->is_published;
        $map->save();

        $message = $map->is_published ? 'تم نشر الخريطة.' : 'تم إخفاء الخريطة من العرض العام.';

        return redirect()->route('admin.maps.index')->with('success', $message);
    }

    public function edit(Request $request, Map $map): View
    {
        $this->ensureOwner($request, $map);

        $zones = $map->zones()->orderBy('sort_order')->orderBy('id')->get();
        $zonesPayload = $zones->map(function (Zone $zone): array {
            return [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type,
                'description' => $zone->description,
                'sort_order' => $zone->sort_order,
                'color' => $zone->color,
                'polygon_json' => $zone->polygon_json,
                'updateAction' => route('admin.zones.update', $zone),
                'deleteAction' => route('admin.zones.destroy', $zone),
            ];
        })->values();

        return view('admin.maps.edit', [
            'map' => $map,
            'zones' => $zones,
            'zonesPayload' => $zonesPayload,
            'zoneTypes' => ['entrance', 'stage', 'booth', 'registration', 'gifts', 'other'],
        ]);
    }

    public function preview(Request $request, Map $map): View
    {
        $this->ensureOwner($request, $map);

        $zones = $map->zones()->orderBy('sort_order')->orderBy('id')->get();
        $zonesPayload = $zones->map(function (Zone $zone): array {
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
            'isPreview' => true,
        ]);
    }

    public function storeZone(Request $request, Map $map): RedirectResponse
    {
        $this->ensureOwner($request, $map);
        $this->normalizeZonePayload($request);

        $validated = $this->validateZonePayload($request);

        $map->zones()->create($validated);

        return redirect()->route('admin.maps.edit', $map)->with('success', 'تم حفظ المنطقة بنجاح.');
    }

    public function updateZone(Request $request, Zone $zone): RedirectResponse
    {
        $zone->loadMissing('map');
        abort_unless($zone->map !== null, 404);

        $this->ensureOwner($request, $zone->map);
        $this->normalizeZonePayload($request);

        $validated = $this->validateZonePayload($request, true);

        $zone->fill($validated);
        $zone->save();

        return redirect()->route('admin.maps.edit', $zone->map)->with('success', 'تم تحديث المنطقة.');
    }

    public function destroyZone(Request $request, Zone $zone): RedirectResponse
    {
        $zone->loadMissing('map');
        abort_unless($zone->map !== null, 404);

        $this->ensureOwner($request, $zone->map);

        $map = $zone->map;
        $zone->delete();

        return redirect()->route('admin.maps.edit', $map)->with('success', 'تم حذف المنطقة.');
    }

    private function ensureOwner(Request $request, Map $map): void
    {
        abort_unless($map->created_by === $request->user()->id, 403);
    }

    private function normalizeZonePayload(Request $request): void
    {
        $polygonInput = $request->input('polygon_json');

        if (is_string($polygonInput)) {
            $decoded = json_decode($polygonInput, true);

            if (is_array($decoded)) {
                $request->merge([
                    'polygon_json' => $decoded,
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateZonePayload(Request $request, bool $isUpdate = false): array
    {
        $requiredOrSometimes = $isUpdate ? 'sometimes' : 'required';

        $validated = $request->validate([
            'name' => [$requiredOrSometimes, 'required', 'string', 'max:255'],
            // 'type' validation معلّق مؤقتاً - القيمة الافتراضية 'other' تُرسَل من الـ form
            'type' => ['sometimes', 'nullable', 'string', Rule::in(['entrance', 'stage', 'booth', 'registration', 'gifts', 'other'])],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'polygon_json' => [$requiredOrSometimes, 'required', 'array', 'min:3'],
            'polygon_json.*.x' => ['required', 'numeric', 'between:0,1'],
            'polygon_json.*.y' => ['required', 'numeric', 'between:0,1'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'color' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);

        // ضبط قيمة افتراضية لـ type إن لم تُرسَل
        if (empty($validated['type'])) {
            $validated['type'] = 'other';
        }

        return $validated;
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
}
