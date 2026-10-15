<?php

namespace App\Http\Controllers;

use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrackController extends Controller
{
    // GET /api/tracks?genre=  – catalog of approved tracks
    public function index(Request $request)
    {
        $q = Track::where('is_approved', true)->with('artist:id,name');
        if ($request->filled('genre')) {
            $q->where('genre', $request->query('genre'));
        }
        return $q->latest()->paginate(15);
    }

    // POST /api/tracks  (artists only, multipart/form-data)
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'genre' => 'required|string|max:50',
            'description' => 'nullable|string|max:2000',
            'audio' => 'required|file|mimes:mp3,wav,ogg|max:20480',
        ]);

        $path = $request->file('audio')->store('tracks', 'public');

        $track = $request->user()->tracks()->create([
            'title' => $data['title'],
            'genre' => $data['genre'],
            'description' => $data['description'] ?? null,
            'audio_path' => $path,
            'is_approved' => false,
        ]);

        return response()->json($track, 201);
    }

    // PATCH /api/tracks/{track}/approve  (admin)
    public function approve(Track $track)
    {
        $track->update(['is_approved' => true]);
        return $track;
    }

    // DELETE /api/tracks/{track}  (admin) – 200 with body
    public function destroy(Track $track)
    {
        Storage::disk('public')->delete($track->audio_path);
        $track->delete();
        return response()->json(['message' => 'Track deleted.']);
    }
}
