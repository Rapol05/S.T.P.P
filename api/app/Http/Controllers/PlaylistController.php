<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\Rating;
use App\Models\Track;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    // GET /api/playlists?search=&user_id=&page=  – published playlists
    public function index(Request $request)
    {
        $q = Playlist::where('is_published', true)
            ->with('user:id,name')->withCount('tracks')->withAvg('ratings', 'score')->latest();
        if ($request->filled('search')) {
            $q->where('title', 'like', '%'.$request->query('search').'%');
        }
        if ($request->filled('user_id')) {
            $q->where('user_id', (int) $request->query('user_id'));
        }
        return $q->paginate(10)->withQueryString();
    }

    // GET /api/playlists/{playlist}
    public function show(Request $request, Playlist $playlist)
    {
        $u = $request->user();
        if (! $playlist->is_published && $u->id !== $playlist->user_id && $u->role !== 'admin') {
            return response()->json(['message' => 'This playlist is not published.'], 403);
        }
        $playlist->load(['user:id,name', 'tracks' => fn ($q) => $q->where('is_approved', true), 'tracks.artist:id,name']);
        $playlist->loadCount('ratings');
        $playlist->loadAvg('ratings', 'score');
        return $playlist;
    }

    // POST /api/playlists
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
        ]);
        return response()->json($request->user()->playlists()->create($data), 201);
    }

    // PUT/PATCH /api/playlists/{playlist}
    public function update(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json(['message' => 'You can only edit your own playlists.'], 403);
        }
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'is_published' => 'sometimes|boolean',
        ]);
        $playlist->update($data);
        return $playlist;
    }

    // DELETE /api/playlists/{playlist} (owner or admin) – 204
    public function destroy(Request $request, Playlist $playlist)
    {
        $u = $request->user();
        if ($playlist->user_id !== $u->id && $u->role !== 'admin') {
            return response()->json(['message' => 'You can only delete your own playlists.'], 403);
        }
        $playlist->delete();
        return response()->noContent();
    }

    // POST /api/playlists/{playlist}/tracks
    public function addTrack(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json(['message' => 'You can only edit your own playlists.'], 403);
        }
        $data = $request->validate(['track_id' => 'required|integer|exists:tracks,id']);
        $track = Track::findOrFail($data['track_id']);

        if (! $track->is_approved) {
            return response()->json(['message' => 'Track is not approved yet.', 'errors' => ['track_id' => ['Track is not approved.']]], 422);
        }
        if ($playlist->tracks()->where('tracks.id', $track->id)->exists()) {
            return response()->json(['message' => 'Track is already in this playlist.'], 409);
        }
        $playlist->tracks()->attach($track->id);
        return response()->json($playlist->load('tracks'), 201);
    }

    // POST /api/playlists/{playlist}/ratings
    public function rate(Request $request, Playlist $playlist)
    {
        if (! $playlist->is_published) {
            return response()->json(['message' => 'Only published playlists can be rated.'], 403);
        }
        if ($playlist->user_id === $request->user()->id) {
            return response()->json(['message' => 'You cannot rate your own playlist.'], 403);
        }
        $data = $request->validate(['score' => 'required|integer|between:1,5']);
        $rating = Rating::updateOrCreate(
            ['playlist_id' => $playlist->id, 'user_id' => $request->user()->id],
            ['score' => $data['score']]
        );
        return response()->json($rating, $rating->wasRecentlyCreated ? 201 : 200);
    }
}
