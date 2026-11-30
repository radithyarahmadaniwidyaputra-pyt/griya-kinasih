<?php
namespace App\Http\Controllers\Api;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\StoreFacilityRequest;
use App\Http\Requests\Facility\UpdateFacilityRequest;
use App\Http\Resources\Api\FacilityResource;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
class FacilityController extends Controller
{
    public function index(): JsonResponse
    {
        $facilities = Facility::latest()->get();
        return ApiResponse::success(
            'Data fasilitas berhasil diambil.',
            FacilityResource::collection($facilities)
        );
    }
    public function show(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Detail fasilitas berhasil diambil.',
            new FacilityResource($facility)
        );
    }
    public function store(StoreFacilityRequest $request): JsonResponse
    {
        $facility = Facility::create($request->validated());
        return ApiResponse::success(
            'Fasilitas berhasil ditambahkan.',
            new FacilityResource($facility),
            201
        );
    }
    public function update(UpdateFacilityRequest $request, Facility $facility): JsonResponse
    {
        $facility->update($request->validated());
        return ApiResponse::success(
            'Fasilitas berhasil diperbarui.',
            new FacilityResource($facility->fresh())
        );
    }
    public function destroy(Facility $facility): JsonResponse
    {
        $facility->delete();
        return ApiResponse::success(
            'Fasilitas berhasil dihapus.'
        );
    }
}
