<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    // Users (profile) and admin actions
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::middleware('role:admin')->group(function () {
        Route::patch('users/{user}/approve', [UserController::class, 'approve']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);
        Route::patch('tracks/{track}/approve', [TrackController::class, 'approve']);
    });

    // Hierarchy: Genre -> Track -> Comment (scoped bindings: child must belong to parent, else 404)
    Route::apiResource('genres', GenreController::class);
    Route::scopeBindings()->group(function () {
        Route::apiResource('genres.tracks', TrackController::class);
        Route::apiResource('genres.tracks.comments', CommentController::class);
    });

    // Flat track catalog (for adding tracks to playlists)
    Route::get('tracks', [TrackController::class, 'catalog']);

    // Playlists
    Route::apiResource('playlists', PlaylistController::class);
    Route::post('playlists/{playlist}/tracks', [PlaylistController::class, 'addTrack']);
    Route::post('playlists/{playlist}/ratings', [PlaylistController::class, 'rate']);
});
