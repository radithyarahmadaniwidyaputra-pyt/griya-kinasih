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
        $user->update($request->validated());

        return ApiResponse::success(
            'Data user berhasil diperbarui.',
            new UserResource($user->fresh())
        );
    }
}
