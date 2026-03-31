<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminZoneController extends Controller
{
    public function index(Request $request, Map $map): JsonResponse
    {
        $this->ensureMapOwner($request, $map);

        $zones = $map->zones()->orderBy('sort_order')->orderBy('id')->get();

        return response()->json([
            'data' => $zones->map(fn (Zone $zone) => $this->serializeZone($zone)),
        ]);
    }

    public function store(Request $request, Map $map): JsonResponse
    {
        $this->ensureMapOwner($request, $map);

        $validated = $this->validateZonePayload($request);

        $zone = $map->zones()->create($validated);

        return response()->json([
            'data' => $this->serializeZone($zone),
        ], 201);
    }

    public function update(Request $request, Zone $zone): JsonResponse
    {
        $this->ensureZoneOwner($request, $zone);

        $validated = $this->validateZonePayload($request, true);

        $zone->fill($validated);
        $zone->save();

        return response()->json([
            'data' => $this->serializeZone($zone),
        ]);
    }

    public function destroy(Request $request, Zone $zone): JsonResponse
    {
        $this->ensureZoneOwner($request, $zone);

        $zone->delete();

        return response()->json([
            'data' => [
                'message' => 'Zone deleted successfully.',
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateZonePayload(Request $request, bool $isUpdate = false): array
    {
        $requiredOrSometimes = $isUpdate ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$requiredOrSometimes, 'required', 'string', 'max:255'],
            'type' => [
                $requiredOrSometimes,
                'required',
                'string',
                Rule::in(['entrance', 'stage', 'booth', 'registration', 'gifts', 'other']),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'polygon_json' => [$requiredOrSometimes, 'required', 'array', 'min:3'],
            'polygon_json.*.x' => ['required', 'numeric', 'between:0,1'],
            'polygon_json.*.y' => ['required', 'numeric', 'between:0,1'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);
    }

    private function ensureMapOwner(Request $request, Map $map): void
    {
        abort_unless($map->created_by === $request->user()->id, 403);
    }

    private function ensureZoneOwner(Request $request, Zone $zone): void
    {
        $zone->loadMissing('map');

        abort_unless($zone->map !== null && $zone->map->created_by === $request->user()->id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeZone(Zone $zone): array
    {
        return [
            'id' => $zone->id,
            'map_id' => $zone->map_id,
            'name' => $zone->name,
            'type' => $zone->type,
            'description' => $zone->description,
            'polygon_json' => $zone->polygon_json,
            'sort_order' => $zone->sort_order,
            'created_at' => optional($zone->created_at)->toISOString(),
            'updated_at' => optional($zone->updated_at)->toISOString(),
        ];
    }
}
