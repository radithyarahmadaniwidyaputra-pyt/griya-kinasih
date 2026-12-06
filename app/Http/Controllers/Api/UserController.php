<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\Api\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        unset($data['avatar'], $data['email']);
        if ($user->role !== \App\Enums\Role::ADMIN) {
            unset($data['phone_number']);
        }

        if ($request->hasFile('avatar')) {
            if (!empty($user->avatar) && !str_starts_with($user->avatar, 'http://') && !str_starts_with($user->avatar, 'https://')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return ApiResponse::success(
            'Data user berhasil diperbarui.',
            new UserResource($user->fresh())
        );
    }
}
