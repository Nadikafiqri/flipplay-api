<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — FlipPlay REST API
|--------------------------------------------------------------------------
|
| Seluruh endpoint didaftarkan di sini dan dapat diverifikasi dengan:
|   php artisan route:list
|
*/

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
