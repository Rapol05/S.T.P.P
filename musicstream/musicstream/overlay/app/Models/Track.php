<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Track extends Model
{
    protected $fillable = ['user_id', 'title', 'genre', 'description', 'audio_path', 'is_approved'];
    protected $hidden = ['audio_path'];
    protected $appends = ['audio_url'];
    protected $casts = ['is_approved' => 'boolean'];

    public function artist() { return $this->belongsTo(User::class, 'user_id'); }

    public function getAudioUrlAttribute(): string
    {
        return url(Storage::disk('public')->url($this->audio_path));
    }
}
