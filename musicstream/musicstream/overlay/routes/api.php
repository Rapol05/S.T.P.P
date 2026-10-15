<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    // Playlists
    Route::get('playlists', [PlaylistController::class, 'index']);
    Route::post('playlists', [PlaylistController::class, 'store']);
    Route::get('playlists/{playlist}', [PlaylistController::class, 'show']);
    Route::put('playlists/{playlist}', [PlaylistController::class, 'update']);
    Route::post('playlists/{playlist}/tracks', [PlaylistController::class, 'addTrack']);
    Route::post('playlists/{playlist}/ratings', [PlaylistController::class, 'rate']);

    // Users & tracks
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::get('tracks', [TrackController::class, 'index']);
    Route::post('tracks', [TrackController::class, 'store'])->middleware('role:artist');

    // Admin
    Route::middleware('role:admin')->group(function () {
        Route::patch('users/{user}/approve', [UserController::class, 'approve']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);
        Route::patch('tracks/{track}/approve', [TrackController::class, 'approve']);
        Route::delete('tracks/{track}', [TrackController::class, 'destroy']);
    });
});
