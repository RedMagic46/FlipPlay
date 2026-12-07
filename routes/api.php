<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreatorStudioController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// 1. Public Routes (Tanpa Autentikasi)
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
});

Route::get('media', [MediaController::class, 'index'])->name('media.index');
Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');

// 2. Protected Routes (Wajib JWT Token - Role user & creator)
Route::middleware(['auth:api'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
    });

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');

    Route::get('users/{user}/collections', [UserCollectionController::class, 'index'])->name('users.collections.index');
    Route::post('users/{user}/collections', [UserCollectionController::class, 'store'])->name('users.collections.store');
    Route::delete('users/{user}/collections/{media}', [UserCollectionController::class, 'destroy'])->name('users.collections.destroy');

    // 3. Creator Studio Routes (Wajib JWT Token + Role creator)
    Route::prefix('creator')->middleware(['role:creator'])->name('creator.')->group(function () {
        Route::apiResource('media', CreatorStudioController::class)->parameters([
            'media' => 'media',
        ]);
        Route::post('media/{media}/thumbnail', [CreatorStudioController::class, 'uploadThumbnail'])
            ->name('media.thumbnail');
    });
});
