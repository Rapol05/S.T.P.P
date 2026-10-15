<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Genre;
use App\Models\Track;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    private function trackVisible(Request $request, Track $track): void
    {
        $u = $request->user();
        if (! $track->is_approved && $u->role !== 'admin' && $u->id !== $track->user_id) {
            abort(response()->json(['message' => 'Track not found.'], 404));
        }
    }

    // GET /api/genres/{genre}/tracks/{track}/comments?search=&user_id=&page=
    public function index(Request $request, Genre $genre, Track $track)
    {
        $this->trackVisible($request, $track);
        $q = $track->comments()->with('user:id,name')->latest();
        if ($request->filled('search')) {
            $q->where('body', 'like', '%'.$request->query('search').'%');
        }
        if ($request->filled('user_id')) {
            $q->where('user_id', (int) $request->query('user_id'));
        }
        $page = $q->paginate(10)->withQueryString();
        $page->getCollection()->each(fn ($c) => $c->setRelation('track', $track));
        return $page;
    }

    // GET /api/genres/{genre}/tracks/{track}/comments/{comment}
    public function show(Request $request, Genre $genre, Track $track, Comment $comment)
    {
        $this->trackVisible($request, $track);
        return $comment->setRelation('track', $track)->load('user:id,name');
    }

    // POST /api/genres/{genre}/tracks/{track}/comments
    public function store(Request $request, Genre $genre, Track $track)
    {
        $this->trackVisible($request, $track);
        $data = $request->validate(['body' => 'required|string|min:2|max:1000']);
        $comment = $track->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        return response()->json($comment->setRelation('track', $track), 201);
    }

    // PUT/PATCH /api/genres/{genre}/tracks/{track}/comments/{comment} (author)
    public function update(Request $request, Genre $genre, Track $track, Comment $comment)
    {
        if ($request->user()->id !== $comment->user_id) {
            return response()->json(['message' => 'You can only edit your own comments.'], 403);
        }
        $data = $request->validate(['body' => 'required|string|min:2|max:1000']);
        $comment->update($data);
        return $comment->setRelation('track', $track);
    }

    // DELETE /api/genres/{genre}/tracks/{track}/comments/{comment} (author or admin) – 204
    public function destroy(Request $request, Genre $genre, Track $track, Comment $comment)
    {
        $u = $request->user();
        if ($u->id !== $comment->user_id && $u->role !== 'admin') {
            return response()->json(['message' => 'You can only delete your own comments.'], 403);
        }
        $comment->delete();
        return response()->noContent();
    }
}
