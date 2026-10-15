<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    protected $fillable = ['user_id', 'title', 'description', 'is_published'];
    protected $casts = ['is_published' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function tracks() { return $this->belongsToMany(Track::class)->withTimestamps(); }
    public function ratings() { return $this->hasMany(Rating::class); }
}
