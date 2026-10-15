<?php

namespace App\Models;

use App\Models\Concerns\HasLinks;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasLinks;

    protected $fillable = ['track_id', 'user_id', 'body'];
    protected $hidden = ['track'];

    public function track() { return $this->belongsTo(Track::class); }
    public function user() { return $this->belongsTo(User::class); }

    protected function hypermedia(): array
    {
        $genreId = $this->relationLoaded('track') ? $this->track->genre_id : null;
        $base = url("/api/genres/{$genreId}/tracks/{$this->track_id}/comments");
        return [
            'self' => "{$base}/{$this->id}",
            'collection' => $base,
            'track' => url("/api/genres/{$genreId}/tracks/{$this->track_id}"),
            'author' => url("/api/users/{$this->user_id}"),
        ];
    }
}
