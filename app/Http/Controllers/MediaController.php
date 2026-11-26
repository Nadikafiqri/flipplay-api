<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    /**
     * GET /api/media — daftar media (opsional filter judul & jenis).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query();

        // Filter pencarian judul (query string ?search=...).
        if ($search = $request->query('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        // Filter jenis (?type=anime).
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $media = $query->latest()->get();

        return MediaResource::collection($media);
    }

    /**
     * GET /api/media/{media} — detail media beserta pengguna yang menyimpannya.
     */
    public function show(Media $media): MediaResource
    {
        $media->load('users');

        return new MediaResource($media);
    }

    /**
     * POST /api/media — tambah media baru.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * PUT/PATCH /api/media/{media} — perbarui media.
     */
    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media->fresh());
    }

    /**
     * DELETE /api/media/{media} — hapus media.
     */
    public function destroy(Media $media): Response
    {
        $media->delete();

        return response()->noContent();
    }
}
