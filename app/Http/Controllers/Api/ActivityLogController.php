<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ActivityLog::query();

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $logs = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Activity logs berhasil diambil.',
            ActivityLogResource::collection($logs)->response()->getData(true)
        );
    }


}
