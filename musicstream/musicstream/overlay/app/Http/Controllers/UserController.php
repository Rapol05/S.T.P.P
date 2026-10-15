<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // GET /api/users/{user}
    public function show(Request $request, User $user)
    {
        $viewer = $request->user();
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'joined_at' => $user->created_at,
            'published_playlists' => $user->playlists()->where('is_published', true)->select('id', 'title', 'description')->get(),
        ];
        if ($user->role === 'artist') {
            $data['tracks'] = $user->tracks()->where('is_approved', true)->select('id', 'title', 'genre')->get();
        }
        if ($viewer->id === $user->id || $viewer->role === 'admin') {
            $data['email'] = $user->email;
            $data['is_approved'] = $user->is_approved;
        }

        return response()->json($data);
    }

    // PATCH /api/users/{user}/approve  (admin)
    public function approve(User $user)
    {
        $user->update(['is_approved' => true]);
        return $user;
    }

    // DELETE /api/users/{user}  (admin) – 204 no body
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot delete yourself.', 'errors' => ['user' => ['Cannot delete own account.']]], 422);
        }
        $user->tokens()->delete();
        $user->delete();
        return response()->noContent();
    }
}
