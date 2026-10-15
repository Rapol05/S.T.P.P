<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\Rating;
use App\Models\Track;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    // GET /api/playlists  – all published playlists
    public function index()
    {
        return Playlist::where('is_published', true)
            ->with('user:id,name')
            ->withCount('tracks')
            ->withAvg('ratings', 'score')
            ->latest()
            ->paginate(10);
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

        $playlist = $request->user()->playlists()->create($data);

        return response()->json($playlist, 201);
    }

    // PUT /api/playlists/{playlist}  – edit description / publish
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
