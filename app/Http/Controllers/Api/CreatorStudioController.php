<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaThumbnailRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreatorStudioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'title', 'genre', 'type']);

        $media = Media::filter($filters)
            ->with('creator')
            ->withCount('users')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar konten Creator Studio berhasil dimuat.',
            'count' => $media->count(),
            'data' => MediaResource::collection($media),
        ], 200);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['creator_id'] = auth('api')->id();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $media = Media::create($data);
        $media->load('creator');

        return response()->json([
            'status' => 'success',
            'message' => "Konten '{$media->title}' berhasil dibuat di Creator Studio.",
            'data' => new MediaResource($media),
        ], 201);
    }

    public function show(Media $media): JsonResponse
    {
        $media->load(['creator', 'users']);
        $media->loadCount('users');

        return response()->json([
            'status' => 'success',
            'message' => 'Detail konten Creator Studio berhasil dimuat.',
            'data' => new MediaResource($media),
        ], 200);
    }

    public function update(UpdateMediaRequest $request, Media $media): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $this->deleteThumbnail($media->thumbnail);
            $data['thumbnail'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $media->update($data);
        $media->load('creator');

        return response()->json([
            'status' => 'success',
            'message' => "Konten '{$media->title}' berhasil diperbarui di Creator Studio.",
            'data' => new MediaResource($media),
        ], 200);
    }

    public function uploadThumbnail(UploadMediaThumbnailRequest $request, Media $media): JsonResponse
    {
        $this->deleteThumbnail($media->thumbnail);

        $path = $this->storeThumbnail($request->file('thumbnail'));
        $media->update(['thumbnail' => $path]);
        $media->load('creator');

        return response()->json([
            'status' => 'success',
            'message' => "Thumbnail untuk konten '{$media->title}' berhasil diunggah.",
            'data' => new MediaResource($media),
        ], 200);
    }

    public function destroy(Media $media): JsonResponse
    {
        $title = $media->title;
        $this->deleteThumbnail($media->thumbnail);
        $media->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Konten '{$title}' berhasil dihapus dari Creator Studio.",
        ], 200);
    }

    private function storeThumbnail(UploadedFile $file): string
    {
        return $file->store('thumbnails', 'public');
    }

    private function deleteThumbnail(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
