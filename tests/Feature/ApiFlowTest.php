<?php

namespace Tests\Feature;

use App\Models\Map;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_me_logout_flow(): void
    {
        $password = 'secret123';
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make($password),
        ]);

        $headers = [
            'origin' => 'http://localhost:3000',
            'referer' => 'http://localhost:3000/',
            'accept' => 'application/json',
        ];

        $this->withHeaders($headers)->get('/sanctum/csrf-cookie')->assertNoContent();

        $this->withHeaders($headers)->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-pass',
        ])->assertStatus(422);

        $this->withHeaders($headers)->postJson('/api/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertOk()->assertJsonPath('data.user.email', $user->email);

        $this->withHeaders($headers)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        $this->withHeaders($headers)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('data.message', 'Logged out successfully.');
    }

    public function test_admin_can_create_update_publish_and_delete_map(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->post('/api/admin/maps', [
            'title' => 'Main Hall',
            'image' => UploadedFile::fake()->image('main-hall.png', 1200, 800),
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.title', 'Main Hall')
            ->assertJsonPath('data.image_width', 1200)
            ->assertJsonPath('data.image_height', 800)
            ->assertJsonPath('data.is_published', false);

        $mapId = $createResponse->json('data.id');
        $imagePath = $createResponse->json('data.image_path');

        $this->assertDatabaseHas('maps', [
            'id' => $mapId,
            'created_by' => $user->id,
            'is_published' => 0,
        ]);

        Storage::disk('public')->assertExists($imagePath);

        $this->patchJson("/api/admin/maps/{$mapId}", [
            'title' => 'Main Hall Updated',
        ])->assertOk()->assertJsonPath('data.title', 'Main Hall Updated');

        $this->postJson("/api/admin/maps/{$mapId}/publish", [
            'is_published' => true,
        ])->assertOk()->assertJsonPath('data.is_published', true);

        $this->deleteJson("/api/admin/maps/{$mapId}")->assertOk();

        $this->assertDatabaseMissing('maps', [
            'id' => $mapId,
        ]);

        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_zone_crud_and_polygon_validation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $map = Map::query()->create([
            'title' => 'Expo Map',
            'slug' => 'expo-map',
            'image_path' => 'maps/expo.png',
            'image_width' => 1000,
            'image_height' => 700,
            'is_published' => false,
            'created_by' => $user->id,
        ]);

        $this->postJson("/api/admin/maps/{$map->id}/zones", [
            'name' => 'Invalid Polygon',
            'type' => 'booth',
            'polygon_json' => [
                ['x' => 0.1, 'y' => 0.1],
                ['x' => 0.2, 'y' => 0.2],
            ],
        ])->assertStatus(422);

        $zoneCreateResponse = $this->postJson("/api/admin/maps/{$map->id}/zones", [
            'name' => 'Booth A1',
            'type' => 'booth',
            'description' => 'Main sponsor booth',
            'polygon_json' => [
                ['x' => 0.1, 'y' => 0.1],
                ['x' => 0.3, 'y' => 0.1],
                ['x' => 0.2, 'y' => 0.3],
            ],
        ]);

        $zoneCreateResponse
            ->assertCreated()
            ->assertJsonPath('data.name', 'Booth A1')
            ->assertJsonPath('data.type', 'booth');

        $zoneId = $zoneCreateResponse->json('data.id');

        $this->patchJson("/api/admin/zones/{$zoneId}", [
            'name' => 'Booth A1 Updated',
            'description' => 'Updated description',
        ])->assertOk()->assertJsonPath('data.name', 'Booth A1 Updated');

        $this->deleteJson("/api/admin/zones/{$zoneId}")->assertOk();

        $this->assertDatabaseMissing('zones', [
            'id' => $zoneId,
        ]);
    }

    public function test_public_endpoints_require_published_map_and_support_search(): void
    {
        $user = User::factory()->create();

        $unpublishedMap = Map::query()->create([
            'title' => 'Private Map',
            'slug' => 'private-map',
            'image_path' => 'maps/private.png',
            'image_width' => 1200,
            'image_height' => 800,
            'is_published' => false,
            'created_by' => $user->id,
        ]);

        $publishedMap = Map::query()->create([
            'title' => 'Public Map',
            'slug' => 'public-map',
            'image_path' => 'maps/public.png',
            'image_width' => 1200,
            'image_height' => 800,
            'is_published' => true,
            'created_by' => $user->id,
        ]);

        Zone::query()->create([
            'map_id' => $publishedMap->id,
            'name' => 'Main Stage',
            'type' => 'stage',
            'description' => 'Opening session',
            'polygon_json' => [
                ['x' => 0.2, 'y' => 0.2],
                ['x' => 0.4, 'y' => 0.2],
                ['x' => 0.3, 'y' => 0.4],
            ],
            'sort_order' => 1,
        ]);

        $this->getJson("/api/public/maps/{$unpublishedMap->slug}")
            ->assertStatus(404);

        $this->getJson("/api/public/maps/{$publishedMap->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $publishedMap->slug)
            ->assertJsonPath('data.zones_count', 1);

        $this->getJson("/api/public/maps/{$publishedMap->slug}/zones")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/public/maps/{$publishedMap->slug}/search?q=stage")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Main Stage');
    }
}
