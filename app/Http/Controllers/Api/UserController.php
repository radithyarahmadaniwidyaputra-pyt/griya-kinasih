<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\Api\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        return ApiResponse::success(
            'User berhasil terautentikasi.',
            new UserResource($user)
        );
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        if (array_key_exists('phone_number', $data) && $data['phone_number'] !== $user->phone_number) {
            $data['phone_verified_at'] = null;
        }

        $user->update($data);

        return ApiResponse::success(
            'Data user berhasil diperbarui.',
            new UserResource($user->fresh())
        );
    }
}
