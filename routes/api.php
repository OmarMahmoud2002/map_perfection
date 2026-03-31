<?php

use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AdminMapController;
use App\Http\Controllers\Api\AdminZoneController;
use App\Http\Controllers\Api\PublicMapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/health', function () {
    return response()->json([
        'data' => [
            'status' => 'ok',
            'service' => 'backend',
        ],
    ]);
});

Route::post('/login', [AdminAuthController::class, 'login'])->middleware('guest');
Route::get('/public/maps/{slug}', [PublicMapController::class, 'show']);
Route::get('/public/maps/{slug}/zones', [PublicMapController::class, 'zones']);
Route::get('/public/maps/{slug}/search', [PublicMapController::class, 'search']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout']);
    Route::get('/me', [AdminAuthController::class, 'me']);

    Route::prefix('admin/maps')->group(function () {
        Route::get('/', [AdminMapController::class, 'index']);
        Route::post('/', [AdminMapController::class, 'store']);
        Route::get('/{map}', [AdminMapController::class, 'show']);
        Route::patch('/{map}', [AdminMapController::class, 'update']);
        Route::delete('/{map}', [AdminMapController::class, 'destroy']);
        Route::post('/{map}/publish', [AdminMapController::class, 'publish']);
        Route::get('/{map}/zones', [AdminZoneController::class, 'index']);
        Route::post('/{map}/zones', [AdminZoneController::class, 'store']);
    });

    Route::patch('/admin/zones/{zone}', [AdminZoneController::class, 'update']);
    Route::delete('/admin/zones/{zone}', [AdminZoneController::class, 'destroy']);
});
