<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Rating;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mk = fn ($n, $e, $r, $ok = true) => User::create([
            'name' => $n, 'email' => $e, 'password' => 'password', 'role' => $r, 'is_approved' => $ok,
        ]);

        $mk('Administratorius', 'admin@musicstream.lt', 'admin');
        $artists = [
            $mk('Neon Harbor', 'artist1@musicstream.lt', 'artist'),
            $mk('Aušra Vėjas', 'artist2@musicstream.lt', 'artist'),
            $mk('Low Tide Collective', 'artist3@musicstream.lt', 'artist'),
        ];
        $mk('Pending Artist', 'pending.artist@musicstream.lt', 'artist', false);
        $listeners = [
            $mk('Jonas Petraitis', 'listener1@musicstream.lt', 'listener'),
            $mk('Greta Kazlauskaitė', 'listener2@musicstream.lt', 'listener'),
            $mk('Mantas Jankauskas', 'listener3@musicstream.lt', 'listener'),
            $mk('Emilija Stankutė', 'listener4@musicstream.lt', 'listener'),
        ];

        $genreData = [
            'Synthwave' => 'Retro-futuristic electronic music inspired by 1980s film scores.',
            'Electronic' => 'Downtempo, IDM and club-oriented electronic music.',
            'Folk' => 'Acoustic and traditional-inspired songs, including Lithuanian folk.',
            'Indie' => 'Independent guitar and bedroom-pop releases.',
            'Ambient' => 'Atmospheric, textural music for focus and relaxation.',
            'Jazz' => 'Modern and classic jazz, from trios to big bands.',
        ];
        $genres = [];
        foreach ($genreData as $name => $desc) {
            $genres[$name] = Genre::create(['name' => $name, 'description' => $desc]);
        }

        // [artist idx, title, genre, description, approved]
        $trackData = [
            [0, 'Midnight Pier', 'Synthwave', 'Late-night drive through a neon-lit harbour.', true],
            [0, 'Chrome Skies', 'Synthwave', 'Retro-futuristic instrumental.', true],
            [0, 'Static Hearts', 'Electronic', 'Downtempo electronic with vocal samples.', true],
            [0, 'Unreleased Demo', 'Electronic', 'Awaiting moderation.', false],
            [1, 'Rytas prie Nemuno', 'Folk', 'Acoustic folk song about a morning by the river.', true],
            [1, 'Vėjo daina', 'Folk', 'Traditional-inspired melody with kanklės.', true],
            [1, 'Samanų stogas', 'Indie', 'Gentle indie ballad.', true],
            [2, 'Slow Current', 'Ambient', 'Ambient textures recorded by the sea.', true],
            [2, 'Salt & Static', 'Ambient', 'Field recordings and soft pads.', true],
            [2, 'Tidal Bloom', 'Jazz', 'Laid-back jazz trio piece.', true],
            [2, 'Harbor Lights', 'Jazz', 'Piano-led evening jazz.', true],
            [1, 'Pending Upload', 'Indie', 'Awaiting moderation.', false],
        ];
        $tracks = [];
        foreach ($trackData as $i => [$a, $title, $g, $desc, $ok]) {
            $tracks[] = Track::create([
                'user_id' => $artists[$a]->id, 'genre_id' => $genres[$g]->id, 'title' => $title,
                'description' => $desc, 'audio_path' => 'tracks/seed-'.($i + 1).'.mp3', 'is_approved' => $ok,
            ]);
        }

        // [track idx, listener idx, comment]
        $comments = [
            [0, 0, 'Perfect soundtrack for a night drive. The synth lead is fantastic.'],
            [0, 1, 'Reminds me of early Kavinsky. Great production!'],
            [1, 2, 'The bass line in the second half is incredible.'],
            [4, 1, 'Labai gražus kūrinys, primena vasaros rytus prie upės.'],
            [4, 3, 'Beautiful vocals and a very warm acoustic sound.'],
            [5, 0, 'Kanklės skamba nuostabiai, norėtųsi daugiau tokių dainų.'],
            [7, 2, 'I put this on whenever I need to focus on studying.'],
            [7, 0, 'Sounds like standing on the shore at dawn.'],
            [9, 1, 'The piano and double bass interplay is wonderful.'],
            [10, 3, 'Ideal evening jazz, thank you for sharing.'],
        ];
        foreach ($comments as [$t, $l, $body]) {
            Comment::create(['track_id' => $tracks[$t]->id, 'user_id' => $listeners[$l]->id, 'body' => $body]);
        }

        $playlistData = [
            [0, 'Night Drive', 'Synth and electronic for long roads.', true, [0, 1, 2]],
            [0, 'Draft Mix', 'Work in progress.', false, [4]],
            [1, 'Lietuviškas ruduo', 'Folk and indie for rainy autumn days.', true, [4, 5, 6]],
            [2, 'Focus & Calm', 'Ambient and jazz for studying.', true, [7, 8, 9, 10]],
            [3, 'Sea & Sound', 'Everything that sounds like the coast.', true, [7, 8, 0]],
            [1, 'Jazz Evenings', 'Smooth evening jazz.', true, [9, 10]],
        ];
        $playlists = [];
        foreach ($playlistData as [$l, $title, $desc, $pub, $idx]) {
            $p = Playlist::create(['user_id' => $listeners[$l]->id, 'title' => $title, 'description' => $desc, 'is_published' => $pub]);
            $p->tracks()->attach(array_map(fn ($i) => $tracks[$i]->id, $idx));
            $playlists[] = $p;
        }
        foreach ([[0, 1, 5], [0, 2, 4], [2, 0, 5], [2, 3, 4], [3, 0, 4], [3, 1, 5], [4, 2, 3], [5, 0, 4]] as [$p, $l, $s]) {
            Rating::create(['playlist_id' => $playlists[$p]->id, 'user_id' => $listeners[$l]->id, 'score' => $s]);
        }
    }
}
