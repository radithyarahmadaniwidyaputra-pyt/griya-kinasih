<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemNotification\StoreSystemNotificationRequest;
use App\Http\Requests\SystemNotification\UpdateSystemNotificationRequest;
use App\Http\Resources\Api\SystemNotificationResource;
use App\Models\SystemNotification;
use App\Helpers\GeneralNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\Role;

class SystemNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SystemNotification::with(['rental.user']);

        if ($request->user()->role !== Role::ADMIN) {
            $query->whereHas('rental', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data notifikasi berhasil diambil.',
            SystemNotificationResource::collection($notifications)->response()->getData(true)
        );
    }

    public function store(StoreSystemNotificationRequest $request): JsonResponse
    {
        $notification = SystemNotification::create($request->validated());

        return ApiResponse::success(
            'Notifikasi berhasil dibuat.',
            new SystemNotificationResource($notification->load(['rental.user'])),
            201
        );
    }

    public function show(Request $request, SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->load('rental.user');

        if ($request->user()->role !== Role::ADMIN && $systemNotification->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return ApiResponse::success(
            'Detail notifikasi berhasil diambil.',
            new SystemNotificationResource($systemNotification)
        );
    }

    public function update(UpdateSystemNotificationRequest $request, SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->update($request->validated());

        return ApiResponse::success(
            'Notifikasi berhasil diperbarui.',
            new SystemNotificationResource($systemNotification->load(['rental.user']))
        );
    }

    public function destroy(SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->delete();

        return ApiResponse::success(
            'Notifikasi berhasil dihapus.'
        );
    }

    public function send(SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->load('rental.user');

        if (!$systemNotification->rental || !$systemNotification->rental->user) {
            return ApiResponse::error('Target user tidak ditemukan untuk notifikasi ini.', 404);
        }

        $user = $systemNotification->rental->user;
        $user->notify(new GeneralNotification(
            $systemNotification->title,
            $systemNotification->message
        ));

        return ApiResponse::success(
            'Notifikasi berhasil dikirimkan via Email ke ' . $user->email
        );
    }
}
