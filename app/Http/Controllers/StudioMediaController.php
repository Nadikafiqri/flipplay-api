<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudioStoreMediaRequest;
use App\Http\Requests\StudioUpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio — CRUD konten untuk role creator.
 *
 * Diproteksi middleware auth:api + role:creator (lihat routes/api.php),
 * sehingga role user / request tanpa token ditolak (403 / 401).
 */
class StudioMediaController extends Controller
{
    /**
     * GET /api/studio/media — daftar konten (opsional filter judul & jenis).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query();

        if ($search = $request->query('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        return MediaResource::collection($query->latest()->get());
    }

    /**
     * GET /api/studio/media/{media} — detail konten.
     */
    public function show(Media $media): MediaResource
    {
        $media->load('users');

        return new MediaResource($media);
    }

    /**
     * POST /api/studio/media — tambah konten (thumbnail opsional, multipart).
     */
    public function store(StudioStoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            // Simpan ke disk public: storage/app/public/thumbnails/xxx.jpg
            $data['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * PUT/PATCH /api/studio/media/{media} — perbarui konten + thumbnail.
     */
    public function update(StudioUpdateMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            // Ganti thumbnail: hapus file lama, simpan file baru.
            if ($media->thumbnail) {
                Storage::disk('public')->delete($media->thumbnail);
            }

            $data['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        } else {
            // Field thumbnail tidak ikut diubah lewat payload non-file.
            unset($data['thumbnail']);
        }

        $media->update($data);

        return new MediaResource($media->fresh());
    }

    /**
     * DELETE /api/studio/media/{media} — hapus konten (+ file thumbnail).
     */
    public function destroy(Media $media): Response
    {
        if ($media->thumbnail) {
            Storage::disk('public')->delete($media->thumbnail);
        }

        $media->delete();

        return response()->noContent();
    }
}
