<?php

use App\Http\Controllers\Web\AdminAuthPageController;
use App\Http\Controllers\Web\AdminMapPageController;
use App\Http\Controllers\Web\PublicMapPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('admin.maps.index')
        : redirect()->route('login');
})->name('root');
Route::get('/map/{slug}', [PublicMapPageController::class, 'show'])->name('public.map.show');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthPageController::class, 'create'])->name('login');
    Route::post('/admin/login', [AdminAuthPageController::class, 'store'])->name('admin.login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/admin/logout', [AdminAuthPageController::class, 'destroy'])->name('admin.logout');

    Route::redirect('/admin', '/admin/maps')->name('admin.dashboard');

    Route::get('/admin/maps', [AdminMapPageController::class, 'index'])->name('admin.maps.index');
    Route::post('/admin/maps', [AdminMapPageController::class, 'store'])->name('admin.maps.store');
    Route::patch('/admin/maps/{map}', [AdminMapPageController::class, 'update'])->name('admin.maps.update');
    Route::delete('/admin/maps/{map}', [AdminMapPageController::class, 'destroy'])->name('admin.maps.destroy');
    Route::post('/admin/maps/{map}/publish', [AdminMapPageController::class, 'publish'])->name('admin.maps.publish');
    Route::get('/admin/maps/{map}/edit', [AdminMapPageController::class, 'edit'])->name('admin.maps.edit');
    Route::get('/admin/maps/{map}/preview', [AdminMapPageController::class, 'preview'])->name('admin.maps.preview');

    Route::post('/admin/maps/{map}/zones', [AdminMapPageController::class, 'storeZone'])->name('admin.zones.store');
    Route::patch('/admin/zones/{zone}', [AdminMapPageController::class, 'updateZone'])->name('admin.zones.update');
    Route::delete('/admin/zones/{zone}', [AdminMapPageController::class, 'destroyZone'])->name('admin.zones.destroy');
});
