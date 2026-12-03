<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gallery\StoreGalleryRequest;
use App\Http\Requests\Gallery\UpdateGalleryRequest;
use App\Http\Resources\Api\GalleryResource;
use App\Models\Gallery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Gallery::query();

        // Jika bukan admin atau diminta khusus tampilan publik (public_only=1), hanya tampilkan yang aktif
        $user = auth('sanctum')->user() ?? $request->user();
        if ($request->boolean('public_only') || !$user || $user->role !== \App\Enums\Role::ADMIN) {
            $query->where('is_active', true);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('caption', 'like', "%{$search}%");
            });
        }

        $galleries = $query->orderBy('order', 'asc')
            ->latest()
            ->paginate($request->query('per_page', 20));

        return ApiResponse::success(
            'Data galeri berhasil diambil.',
            GalleryResource::collection($galleries)->response()->getData(true)
        );
    }

    public function show(Gallery $gallery): JsonResponse
    {
        return ApiResponse::success(
            'Detail galeri berhasil diambil.',
            new GalleryResource($gallery)
        );
    }

    public function store(StoreGalleryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $path = $request->file('image')->store('galleries', 'public');
        $validated['image_path'] = $path;
        unset($validated['image']);

        $gallery = Gallery::create($validated);

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::PROPERTY,
            "Foto galeri baru ditambahkan.",
            "Admin menambahkan foto galeri: {$gallery->title} (ID: {$gallery->id})."
        );

        return ApiResponse::success(
            'Foto galeri berhasil ditambahkan.',
            new GalleryResource($gallery),
            201
        );
    }

    public function update(UpdateGalleryRequest $request, Gallery $gallery): JsonResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($gallery->image_path && Storage::disk('public')->exists($gallery->image_path)) {
                Storage::disk('public')->delete($gallery->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('galleries', 'public');
            unset($validated['image']);
        }

        $gallery->update($validated);

        return ApiResponse::success(
            'Foto galeri berhasil diperbarui.',
            new GalleryResource($gallery->fresh())
        );
    }

    public function destroy(Gallery $gallery): JsonResponse
    {
        if ($gallery->image_path && Storage::disk('public')->exists($gallery->image_path)) {
            Storage::disk('public')->delete($gallery->image_path);
        }

        $gallery->delete();

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::PROPERTY,
            "Foto galeri dihapus.",
            "Admin menghapus foto galeri ID: {$gallery->id}."
        );

        return ApiResponse::success(
            'Foto galeri berhasil dihapus.'
        );
    }
}
