<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CollectionController extends Controller
{
    /**
     * GET /api/users — daftar pengguna (dengan koleksinya).
     */
    public function users(): AnonymousResourceCollection
    {
        return UserResource::collection(User::with('media')->latest()->get());
    }

    /**
     * GET /api/users/{user}/media — koleksi media milik seorang pengguna.
     */
    public function index(User $user): AnonymousResourceCollection
    {
        return MediaResource::collection($user->media()->latest('media.created_at')->get());
    }

    /**
     * POST /api/users/{user}/media/{media} — tambah media ke koleksi pengguna.
     *
     * Custom action: mengubah relasi many-to-many pada tabel pivot media_user.
     */
    public function store(Request $request, User $user, Media $media): JsonResponse
    {
        // Cek duplikat sebelum attach (jendela race condition ditutup juga
        // oleh unique constraint di migration).
        if ($user->media()->where('media.id', $media->id)->exists()) {
            return response()->json([
                'message' => "Media '{$media->title}' sudah ada di koleksi {$user->name}.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->media()->attach($media);

        return (new MediaResource($media->load('users')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * DELETE /api/users/{user}/media/{media} — hapus media dari koleksi pengguna.
     */
    public function destroy(User $user, Media $media): Response
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            abort(Response::HTTP_NOT_FOUND, "Media '{$media->title}' tidak ada di koleksi {$user->name}.");
        }

        $user->media()->detach($media);

        return response()->noContent();
    }
}
