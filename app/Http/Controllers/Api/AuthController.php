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
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function googleLogin(GoogleAuthRequest $request)
    {
        $payload = $this->verifyGoogleIdToken($request->token);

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

        $avatarUrl = !empty($payload['picture']) && is_string($payload['picture'])
            ? $payload['picture']
            : null;

        if ($user) {
            $updates = [];
            if ($user->google_id !== $payload['sub']) {
                $updates['google_id'] = $payload['sub'];
            }
            if ($avatarUrl !== null && $user->avatar !== $avatarUrl) {
                $updates['avatar'] = $avatarUrl;
            }
            if (!empty($updates)) {
                $user->update($updates);
            }
        } else {
            $user = User::create([
                'google_id' => $payload['sub'],
                'avatar' => $avatarUrl,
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

    protected function verifyGoogleIdToken(string $token): ?array
    {
        try {
            $client = new GoogleClient([
                'client_id' => config('services.google.client_id'),
            ]);

            $payload = $client->verifyIdToken($token);

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            return null;
        }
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
