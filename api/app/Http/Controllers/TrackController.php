<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrackController extends Controller
{
    private function visible(Request $request, Track $track): bool
    {
        $u = $request->user();
        return $track->is_approved || $u->role === 'admin' || $u->id === $track->user_id;
    }

    // GET /api/genres/{genre}/tracks?title=&artist_id=&page=
    public function index(Request $request, Genre $genre)
    {
        $u = $request->user();
        $q = $genre->tracks()->with('artist:id,name')->withCount('comments');
        if ($u->role !== 'admin') {
            $q->where(fn ($w) => $w->where('is_approved', true)->orWhere('user_id', $u->id));
        }
        if ($request->filled('title')) {
            $q->where('title', 'like', '%'.$request->query('title').'%');
        }
        if ($request->filled('artist_id')) {
            $q->where('user_id', (int) $request->query('artist_id'));
        }
        return $q->latest()->paginate(10)->withQueryString();
    }

    // GET /api/genres/{genre}/tracks/{track}
    public function show(Request $request, Genre $genre, Track $track)
    {
        if (! $this->visible($request, $track)) {
            return response()->json(['message' => 'Track not found.'], 404);
        }
        return $track->load('artist:id,name')->loadCount('comments');
    }

    // POST /api/genres/{genre}/tracks (artist, multipart/form-data)
    public function store(Request $request, Genre $genre)
    {
        $this->requireRole($request, 'artist');
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'audio' => 'required|file|mimes:mp3,wav,ogg|max:20480',
        ]);

        $track = $genre->tracks()->create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'audio_path' => $request->file('audio')->store('tracks', 'public'),
            'is_approved' => false,
        ]);

        return response()->json($track, 201);
    }

    // PUT/PATCH /api/genres/{genre}/tracks/{track} (owner or admin, JSON)
    public function update(Request $request, Genre $genre, Track $track)
    {
        $u = $request->user();
        if ($u->role !== 'admin' && $u->id !== $track->user_id) {
            return response()->json(['message' => 'You can only edit your own tracks.'], 403);
        }
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'genre_id' => 'sometimes|required|integer|exists:genres,id',
        ]);
        $track->update($data);
        return $track;
    }

    // DELETE /api/genres/{genre}/tracks/{track} (owner or admin) – 200 with body
    public function destroy(Request $request, Genre $genre, Track $track)
    {
        $u = $request->user();
        if ($u->role !== 'admin' && $u->id !== $track->user_id) {
            return response()->json(['message' => 'You can only delete your own tracks.'], 403);
        }
        Storage::disk('public')->delete($track->audio_path);
        $track->delete();
        return response()->json(['message' => 'Track deleted.']);
    }

    // PATCH /api/tracks/{track}/approve (admin)
    public function approve(Track $track)
    {
        $track->update(['is_approved' => true]);
        return $track;
    }

    // GET /api/tracks?genre_id=&title=  – flat catalog of approved tracks
    public function catalog(Request $request)
    {
        $q = Track::where('is_approved', true)->with('artist:id,name', 'genre:id,name');
        if ($request->filled('genre_id')) {
            $q->where('genre_id', (int) $request->query('genre_id'));
        }
        if ($request->filled('title')) {
            $q->where('title', 'like', '%'.$request->query('title').'%');
        }
        return $q->latest()->paginate(15)->withQueryString();
    }
}
