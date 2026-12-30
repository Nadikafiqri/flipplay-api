<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    /** @use HasFactory<\Database\Factories\MediaFactory> */
    use HasFactory;

    /**
     * Atribut yang boleh diisi mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'type',
        'genre',
        'year',
        'rating',
        'episodes',
        'studio',
        'chapters',
        'volumes',
        'author',
        'network',
        'country',
        'status',
        'thumbnail',
    ];

    /**
     * Tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'year' => 'integer',
        'rating' => 'float',
        'episodes' => 'integer',
        'chapters' => 'integer',
        'volumes' => 'integer',
    ];

    /**
     * Relasi many-to-many: media masuk ke koleksi (library) beberapa pengguna.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
