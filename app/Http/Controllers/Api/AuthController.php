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
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function googleLogin(GoogleAuthRequest $request)
    {
        if ($request->filled('access_token')) {
            $payload = $this->verifyGoogleAccessToken((string) $request->input('access_token'));
        } else {
            $rawToken = (string) $request->input('token');
            $payload = substr_count($rawToken, '.') === 2
                ? $this->verifyGoogleIdToken($rawToken)
                : $this->verifyGoogleAccessToken($rawToken);
        }

        if (
            !$payload ||
            empty($payload['sub']) ||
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
            $hasCustomLocalAvatar = !empty($user->avatar)
                && !str_starts_with($user->avatar, 'http://')
                && !str_starts_with($user->avatar, 'https://');
            if ($avatarUrl !== null && !$hasCustomLocalAvatar && $user->avatar !== $avatarUrl) {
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
        $candidateClientIds = array_values(array_unique(array_filter([
            config('services.google.client_id'),
            config('services.google.android_client_id'),
        ])));

        foreach ($candidateClientIds as $clientId) {
            try {
                $client = new GoogleClient([
                    'client_id' => $clientId,
                ]);

                $payload = $client->verifyIdToken($token);
                if (is_array($payload)) {
                    return $payload;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    protected function verifyGoogleAccessToken(string $accessToken): ?array
    {
        $candidateClientIds = array_values(array_unique(array_filter([
            config('services.google.client_id'),
            config('services.google.android_client_id'),
        ])));

        if (empty($candidateClientIds) || trim($accessToken) === '') {
            return null;
        }

        try {
            $tokenInfoRes = Http::timeout(8)
                ->acceptJson()
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'access_token' => $accessToken,
                ]);

            if (!$tokenInfoRes->successful()) {
                return null;
            }

            $tokenInfo = $tokenInfoRes->json();
            if (!is_array($tokenInfo)) {
                return null;
            }

            $aud = (string) ($tokenInfo['aud'] ?? '');
            $azp = (string) ($tokenInfo['azp'] ?? '');
            $clientMatched = in_array($aud, $candidateClientIds, true)
                || in_array($azp, $candidateClientIds, true);

            if (!$clientMatched || (int) ($tokenInfo['expires_in'] ?? 0) <= 0) {
                return null;
            }

            $userInfoRes = Http::timeout(8)
                ->acceptJson()
                ->withToken($accessToken)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (!$userInfoRes->successful()) {
                return null;
            }

            $userInfo = $userInfoRes->json();
            if (!is_array($userInfo)) {
                return null;
            }

            $emailVerifiedRaw = $userInfo['email_verified'] ?? ($tokenInfo['email_verified'] ?? false);

            return [
                'sub' => $userInfo['sub'] ?? ($tokenInfo['sub'] ?? null),
                'email' => $userInfo['email'] ?? ($tokenInfo['email'] ?? null),
                'email_verified' => filter_var($emailVerifiedRaw, FILTER_VALIDATE_BOOLEAN),
                'name' => $userInfo['name'] ?? null,
                'picture' => $userInfo['picture'] ?? null,
            ];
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
