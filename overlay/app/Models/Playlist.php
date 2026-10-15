<?php

namespace App\Models;

use App\Models\Concerns\HasLinks;
use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    use HasLinks;

    protected $fillable = ['user_id', 'title', 'description', 'is_published'];
    protected $casts = ['is_published' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function tracks() { return $this->belongsToMany(Track::class)->withTimestamps(); }
    public function ratings() { return $this->hasMany(Rating::class); }

    protected function hypermedia(): array
    {
        return [
            'self' => url("/api/playlists/{$this->id}"),
            'tracks' => url("/api/playlists/{$this->id}/tracks"),
            'ratings' => url("/api/playlists/{$this->id}/ratings"),
            'owner' => url("/api/users/{$this->user_id}"),
            'collection' => url('/api/playlists'),
        ];
    }
}
