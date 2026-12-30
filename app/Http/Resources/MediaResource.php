<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'year' => $this->year,
            'rating' => $this->rating,
            'episodes' => $this->episodes,
            'studio' => $this->studio,
            'chapters' => $this->chapters,
            'volumes' => $this->volumes,
            'author' => $this->author,
            'network' => $this->network,
            'country' => $this->country,
            'status' => $this->status,

            // URL publik thumbnail (file tersimpan di disk public).
            'thumbnail' => $this->thumbnail
                ? url('storage/'.$this->thumbnail)
                : null,

            // Hanya muncul bila relasi dimuat via load('users').
            'users' => UserResource::collection($this->whenLoaded('users')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
