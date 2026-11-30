<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleAuthRequest;
use App\Http\Resources\Api\AuthResource;
use App\Models\User;
use Google\Client as GoogleClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function googleLogin(GoogleAuthRequest $request)
    {
        $client = new GoogleClient([
            'client_id' => config('services.google.client_id'),
        ]);

        $payload = $client->verifyIdToken($request->token);

        if (
            !$payload ||
            empty($payload['email']) ||
            empty($payload['email_verified']) ||
            $payload['email_verified'] !== true
        ) {
            throw new ApiException(
                'Token Google tidak valid atau email belum terverifikasi.',
                401
            );
        }

        $user = User::where('google_id', $payload['sub'])
            ->orWhere('email', $payload['email'])
            ->first();

        if ($user) {
            if ($user->google_id !== $payload['sub']) {
                $user->update(['google_id' => $payload['sub']]);
            }
        } else {
            $user = User::create([
                'google_id' => $payload['sub'],
                'name' => $payload['name'] ?? $payload['email'],
                'email' => $payload['email'],
            ]);
        }

        $user->tokens()->delete();

        $apiToken = $user
            ->createToken('api_access_token')
            ->plainTextToken;

        return ApiResponse::success(
            'Autentikasi berhasil.',
            new AuthResource([
                'user' => $user,
                'apiToken' => $apiToken,
            ])
        );
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || $user->password === '-' || !Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('Email atau password salah.', null, 401);
        }

        $apiToken = $user->createToken('api_access_token')->plainTextToken;

        return ApiResponse::success(
            'Autentikasi berhasil.',
            new AuthResource([
                'user' => $user,
                'apiToken' => $apiToken,
            ])
        );
    }


    public function logout(Request $request)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::success(
            'Logout berhasil.'
        );
    }
}
