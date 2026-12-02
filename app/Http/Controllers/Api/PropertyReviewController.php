<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyReview\StorePropertyReviewRequest;
use App\Http\Requests\PropertyReview\UpdatePropertyReviewRequest;
use App\Http\Resources\Api\PropertyReviewResource;
use App\Models\PropertyReview;
use App\Models\Property;
use App\Http\Resources\Api\PropertyReviewStatisticResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PropertyReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PropertyReview::with(['user', 'property']);

        if ($propertyId = $request->query('property_id')) {
            $query->where('property_id', $propertyId);
        }

        if ($rating = $request->query('rating')) {
            $query->where('rating', $rating);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('property', function ($qProperty) use ($search) {
                    $qProperty->where('name', 'like', "%{$search}%");
                })->orWhereHas('user', function ($qUser) use ($search) {
                    $qUser->where('name', 'like', "%{$search}%");
                });
            });
        }

        $reviews = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data ulasan berhasil diambil.',
            PropertyReviewResource::collection($reviews)->response()->getData(true)
        );
    }

    public function store(StorePropertyReviewRequest $request): JsonResponse
    {
        $alreadyReviewed = PropertyReview::where('user_id', $request->user()->id)
            ->where('property_id', $request->property_id)
            ->exists();

        if ($alreadyReviewed) {
            return ApiResponse::error('Anda sudah memberikan ulasan untuk properti ini.', null, 400);
        }

        $review = PropertyReview::create([
            'user_id' => $request->user()->id,
            'property_id' => $request->property_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        $review->load('property');

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::REVIEW,
            "Review baru diterima untuk sebuah properti.",
            "{$request->user()->name} memberikan rating {$request->rating}/5 untuk properti {$review->property->name}."
        );

        return ApiResponse::success(
            'Ulasan berhasil ditambahkan.',
            new PropertyReviewResource($review->load(['user', 'property'])),
            201
        );
    }

    public function show(PropertyReview $propertyReview): JsonResponse
    {
        return ApiResponse::success(
            'Detail ulasan berhasil diambil.',
            new PropertyReviewResource($propertyReview->load(['user', 'property']))
        );
    }

    public function update(UpdatePropertyReviewRequest $request, PropertyReview $propertyReview): JsonResponse
    {
        if ($request->user()->id !== $propertyReview->user_id) {
            return ApiResponse::error('Anda tidak berhak mengubah ulasan ini.', null, 403);
        }

        $propertyReview->update($request->validated());

        return ApiResponse::success(
            'Ulasan berhasil diperbarui.',
            new PropertyReviewResource($propertyReview->load(['user', 'property']))
        );
    }

    public function destroy(PropertyReview $propertyReview, Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->role !== \App\Enums\Role::ADMIN && $user->id !== $propertyReview->user_id) {
            return ApiResponse::error('Anda tidak berhak menghapus ulasan ini.', null, 403);
        }

        $propertyReview->delete();

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::REVIEW,
            "Ulasan properti dihapus.",
            "{$user->name} (" . ($user->role === \App\Enums\Role::ADMIN ? 'Admin' : 'User') . ") menghapus ulasan ID: {$propertyReview->id}."
        );

        return ApiResponse::success(
            'Ulasan berhasil dihapus.'
        );
    }

    public function statistics(Request $request): JsonResponse
    {
        $totalReviews = PropertyReview::count();
        $averageRating = PropertyReview::avg('rating') ?? 0;
        $fiveStarCount = PropertyReview::where('rating', 5)->count();
        $belowThreeCount = PropertyReview::where('rating', '<', 3)->count();
        
        $ratingDistribution = PropertyReview::select('rating', DB::raw('count(*) as count'))
            ->groupBy('rating')
            ->orderBy('rating', 'desc')
            ->get()
            ->pluck('count', 'rating')
            ->toArray();

        $distribution = [];
        for ($i = 5; $i >= 1; $i--) {
            $distribution[$i] = $ratingDistribution[$i] ?? 0;
        }

        $data = [
            'total_reviews' => $totalReviews,
            'average_rating' => round((float) $averageRating, 1),
            'five_star_reviews' => $fiveStarCount,
            'below_three_reviews' => $belowThreeCount,
            'rating_distribution' => (object) $distribution,
        ];

        return ApiResponse::success(
            'Statistik ulasan berhasil diambil.', 
            new PropertyReviewStatisticResource($data)
        );
    }

    public function propertyReviews(Property $property, Request $request): JsonResponse
    {
        $query = $property->reviews()->with(['user']);

        if ($rating = $request->query('rating')) {
            $query->where('rating', $rating);
        }

        $reviews = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Ulasan properti berhasil diambil.',
            PropertyReviewResource::collection($reviews)->response()->getData(true)
        );
    }
}
