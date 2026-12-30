<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\StudioMediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — FlipPlay REST API
|--------------------------------------------------------------------------
|
| Dipisah menjadi tiga kelompok yang jelas:
|
| 1. PUBLIC      — katalog, koleksi, dan autentikasi (tanpa token)
| 2. PROTECTED   — auth:api, butuh token JWT valid
| 3. CREATOR     — auth:api + role:creator (Creator Studio)
|
| Verifikasi seluruh route dengan:
|   php artisan route:list
|
*/

// ==========================================================================
// 1. PUBLIC ROUTES
// ==========================================================================

// CRUD standar entitas Media (+ filter pencarian judul pada index).
// Parameter dipaksa bernama {media} agar cocok dengan signature method
// controller (Laravel default menyingularkan "media" menjadi "medium").
Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);

// Endpoint koleksi pengguna (relasi many-to-many media <-> users).
Route::prefix('users')->group(function () {
    Route::get('/', [CollectionController::class, 'users']);
    Route::get('/{user}/media', [CollectionController::class, 'index']);
    Route::post('/{user}/media/{media}', [CollectionController::class, 'store']);
    Route::delete('/{user}/media/{media}', [CollectionController::class, 'destroy']);
});

// Autentikasi: register & login bersifat public (menghasilkan token).
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// ==========================================================================
// 2. PROTECTED ROUTES — auth:api (token JWT wajib)
// ==========================================================================

Route::middleware('auth:api')->prefix('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

// ==========================================================================
// 3. CREATOR STUDIO — auth:api + role:creator (hanya role creator)
// ==========================================================================
// Role user / tanpa token → ditolak (403 / 401).

Route::name('studio.')->prefix('studio')->middleware(['auth:api', 'role:creator'])->group(function () {
    Route::apiResource('media', StudioMediaController::class)->parameters(['media' => 'media']);
});
