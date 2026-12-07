<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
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
            'message' => 'Daftar media FlipPlay berhasil dimuat.',
            'count' => $media->count(),
            'data' => MediaResource::collection($media),
        ], 200);
    }

    public function show(Media $media): JsonResponse
    {
        $media->load(['creator', 'users']);
        $media->loadCount('users');

        return response()->json([
            'status' => 'success',
            'message' => 'Detail media berhasil dimuat.',
            'data' => new MediaResource($media),
        ], 200);
    }
}
