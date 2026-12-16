<?php
namespace App\Http\Controllers\Api;
use App\Enums\PropertyStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Resources\Api\PropertyResource;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\Rental;
use App\Services\BookingExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class PropertyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        BookingExpiryService::processExpiredWaitingLists();
        $query = Property::with(['images', 'facilities']);
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priceSort = $request->query('sort_price')) {
            $direction = strtolower($priceSort) === 'asc' ? 'asc' : 'desc';
            $query->orderBy('price', $direction);
        } else {
            $query->latest();
        }

        $properties = $query->paginate($request->query('per_page', 10));
        return ApiResponse::success(
            'Data properti berhasil diambil.',
            PropertyResource::collection($properties)->response()->getData(true)
        );
    }
    public function show(Property $property): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        BookingExpiryService::processExpiredWaitingLists($property->id);
        $property->refresh();
        $property->load(['images', 'facilities', 'topReview.user']);
        return ApiResponse::success(
            'Detail properti berhasil diambil.',
            new PropertyResource($property)
        );
    }
    public function store(StorePropertyRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $facilities = $validated['facilities'] ?? [];
        $images = $request->file('images', []);
        unset($validated['facilities'], $validated['images']);
        $property = Property::create($validated);
        $property->refresh();
        if (($property->unit ?? 0) > 0 && ($property->occupied_unit ?? 0) >= $property->unit && $property->status !== PropertyStatus::MAINTENANCE) {
            $property->update(['status' => PropertyStatus::FULL]);
        }
        if (!empty($facilities)) {
            $property->facilities()->attach($facilities);
        }
        foreach ($images as $image) {
            $path = $image->store('properties', 'public');
            $property->images()->create(['image_path' => $path]);
        }
        $property->load(['images', 'facilities']);
        return ApiResponse::success(
            'Properti berhasil ditambahkan.',
            new PropertyResource($property),
            201
        );
    }
    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $validated = $request->validated();
        $facilities = $validated['facilities'] ?? ($request->boolean('facilities_submitted') ? [] : null);
        $deletedImages = $validated['deleted_images'] ?? [];
        $images = $request->file('images', []);
        unset($validated['facilities'], $validated['facilities_submitted'], $validated['images'], $validated['deleted_images']);
        $explicitStatus = $validated['status'] ?? null;
        $property->update($validated);
        $property->refresh();
        if ($explicitStatus === null && $property->status !== PropertyStatus::MAINTENANCE) {
            if (($property->unit ?? 0) > 0 && ($property->occupied_unit ?? 0) >= $property->unit) {
                $property->update(['status' => PropertyStatus::FULL]);
            } elseif (($property->occupied_unit ?? 0) < ($property->unit ?? 0) && $property->status === PropertyStatus::FULL) {
                $property->update(['status' => PropertyStatus::AVAILABLE]);
            }
        }
        $property->refresh();
        if ($property->status === PropertyStatus::AVAILABLE) {
            BookingExpiryService::offerAvailableUnitsToWaitingList($property);
        }
        if ($facilities !== null) {
            $property->facilities()->sync($facilities);
        }
        if (!empty($deletedImages)) {
            $oldImages = PropertyImage::whereIn('id', $deletedImages)
                ->where('property_id', $property->id)
                ->get();
            foreach ($oldImages as $oldImage) {
                Storage::disk('public')->delete($oldImage->image_path);
                $oldImage->delete();
            }
        }
        foreach ($images as $image) {
            $path = $image->store('properties', 'public');
            $property->images()->create(['image_path' => $path]);
        }
        $property->load(['images', 'facilities']);
        return ApiResponse::success(
            'Properti berhasil diperbarui.',
            new PropertyResource($property->fresh(['images', 'facilities']))
        );
    }
    public function destroy(Property $property, Request $request): JsonResponse
    {
        if (Rental::where('property_id', $property->id)->exists()) {
            return ApiResponse::error(
                'Properti tidak dapat dihapus karena masih memiliki riwayat sewaan.',
                null,
                409
            );
        }

        foreach ($property->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }
        $property->delete();
        return ApiResponse::success(
            'Properti berhasil dihapus.'
        );
    }
}
