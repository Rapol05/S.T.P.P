<?php

namespace App\Models;

use App\Models\Concerns\HasLinks;
use Illuminate\Database\Eloquent\Model;

class Genre extends Model
{
    use HasLinks;

    protected $fillable = ['name', 'description'];

    public function tracks() { return $this->hasMany(Track::class); }

    protected function hypermedia(): array
    {
        return [
            'self' => url("/api/genres/{$this->id}"),
            'tracks' => url("/api/genres/{$this->id}/tracks"),
            'collection' => url('/api/genres'),
        ];
    }
}
