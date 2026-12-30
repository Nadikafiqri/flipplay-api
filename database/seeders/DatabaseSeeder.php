<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = User::factory()->count(2)->create();

        // ==================================================================
        // Akun bawaan untuk pengujian Postman (password: "password")
        // ==================================================================
        // Role 'user' adalah default database — register juga selalu menghasilkan user.
        User::factory()->create([
            'name' => 'Pengguna FlipPlay',
            'email' => 'user@flipplay.test',
        ]);

        // Satu-satunya cara membuat akun role 'creator' adalah melalui seeder
        // (role tidak pernah ditentukan dari request register).
        User::factory()->create([
            'name' => 'Creator FlipPlay',
            'email' => 'creator@flipplay.test',
            'role' => 'creator',
        ]);

        $media = [
            Media::create([
                'title' => 'Attack on Titan',
                'type' => 'anime',
                'genre' => 'Action, Dark Fantasy',
                'year' => 2013,
                'rating' => 9.0,
                'episodes' => 89,
                'studio' => 'Wit Studio / MAPPA',
                'status' => 'completed',
            ]),
            Media::create([
                'title' => 'One Piece',
                'type' => 'anime',
                'genre' => 'Adventure, Shounen',
                'year' => 1999,
                'rating' => 8.7,
                'episodes' => 1100,
                'studio' => 'Toei Animation',
                'status' => 'ongoing',
            ]),
            Media::create([
                'title' => 'Berserk',
                'type' => 'manga',
                'genre' => 'Dark Fantasy, Action',
                'year' => 1989,
                'rating' => 9.5,
                'chapters' => 374,
                'author' => 'Kentaro Miura',
                'status' => 'ongoing',
            ]),
            Media::create([
                'title' => 'Death Note',
                'type' => 'manga',
                'genre' => 'Thriller, Supernatural',
                'year' => 2003,
                'rating' => 8.6,
                'chapters' => 108,
                'author' => 'Tsugumi Ohba',
                'status' => 'completed',
            ]),
            Media::create([
                'title' => 'Reply 1988',
                'type' => 'drama',
                'genre' => 'Family, Romance, Comedy',
                'year' => 2015,
                'rating' => 9.2,
                'episodes' => 20,
                'network' => 'tvN',
                'country' => 'South Korea',
                'status' => 'completed',
            ]),
            Media::create([
                'title' => 'Sword Art Online',
                'type' => 'light_novel',
                'genre' => 'Fantasy, Action',
                'year' => 2002,
                'rating' => 8.2,
                'volumes' => 27,
                'author' => 'Reki Kawahara',
                'status' => 'ongoing',
            ]),
        ];

        // Koleksi awal: user pertama menyimpan beberapa media.
        $users[0]->media()->attach([$media[0]->id, $media[1]->id, $media[4]->id]);
        $users[1]->media()->attach([$media[2]->id, $media[5]->id]);
    }
}
