<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\Http\Request;

class GenreController extends Controller
{
    // GET /api/genres?search=&page=
    public function index(Request $request)
    {
        $q = Genre::withCount('tracks')->orderBy('name');
        if ($request->filled('search')) {
            $q->where('name', 'like', '%'.$request->query('search').'%');
        }
        return $q->paginate(10)->withQueryString();
    }

    // GET /api/genres/{genre}
    public function show(Genre $genre)
    {
        return $genre->loadCount('tracks');
    }

    // POST /api/genres (admin)
    public function store(Request $request)
    {
        $this->requireRole($request, 'admin');
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:genres,name',
            'description' => 'nullable|string|max:1000',
        ]);
        return response()->json(Genre::create($data), 201);
    }

    // PUT/PATCH /api/genres/{genre} (admin)
    public function update(Request $request, Genre $genre)
    {
        $this->requireRole($request, 'admin');
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:60|unique:genres,name,'.$genre->id,
            'description' => 'nullable|string|max:1000',
        ]);
        $genre->update($data);
        return $genre;
    }

    // DELETE /api/genres/{genre} (admin) – only empty genres
    public function destroy(Request $request, Genre $genre)
    {
        $this->requireRole($request, 'admin');
        if ($genre->tracks()->exists()) {
            return response()->json(['message' => 'Genre still has tracks and cannot be deleted.'], 409);
        }
        $genre->delete();
        return response()->noContent();
    }
}
