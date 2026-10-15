<?php

namespace App\Models;

use App\Models\Concerns\HasLinks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Track extends Model
{
    use HasLinks;

    protected $fillable = ['user_id', 'genre_id', 'title', 'description', 'audio_path', 'is_approved'];
    protected $hidden = ['audio_path'];
    protected $appends = ['audio_url'];
    protected $casts = ['is_approved' => 'boolean'];

    public function artist() { return $this->belongsTo(User::class, 'user_id'); }
    public function genre() { return $this->belongsTo(Genre::class); }
    public function comments() { return $this->hasMany(Comment::class); }

    public function getAudioUrlAttribute(): string
    {
        return url(Storage::disk('public')->url($this->audio_path));
    }

    protected function hypermedia(): array
    {
        $base = "/api/genres/{$this->genre_id}/tracks";
        return [
            'self' => url("{$base}/{$this->id}"),
            'comments' => url("{$base}/{$this->id}/comments"),
            'genre' => url("/api/genres/{$this->genre_id}"),
            'artist' => url("/api/users/{$this->user_id}"),
            'collection' => url($base),
        ];
    }
}
