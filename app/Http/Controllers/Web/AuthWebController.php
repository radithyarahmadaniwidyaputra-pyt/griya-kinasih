<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthWebController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $redirect = $request->query('redirect');
            $safeRedirect = ($redirect && (str_starts_with($redirect, url('/')) || str_starts_with($redirect, '/')))
                ? $redirect
                : '';

            if ($user->role === Role::ADMIN) {
                return $safeRedirect !== '' ? redirect()->to($safeRedirect) : redirect()->route('admin.dashboard');
            }

            if (!$user->isWhatsappVerified()) {
                return redirect()->route('whatsapp.verify', $safeRedirect !== '' ? ['redirect' => $safeRedirect] : []);
            }

            return $safeRedirect !== '' ? redirect()->to($safeRedirect) : redirect()->route('beranda');
        }

        return view('pages.login', [
            'googleClientId' => config('services.google.client_id'),
            'redirectTo' => $request->query('redirect', ''),
        ]);
    }

    public function syncSession(Request $request)
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau sesi tidak ditemukan.',
            ], 401);
        }

        $switchingUser = !Auth::check() || (string) Auth::id() !== (string) $user->id;
        Auth::login($user);
        if ($switchingUser) {
            $request->session()->regenerate();
        }

        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'GK';

        $userPayload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone_number,
            'phone_number' => $user->phone_number,
            'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
            'is_whatsapp_verified' => $user->isWhatsappVerified(),
            'is_profile_complete' => $user->isWhatsappVerified(),
            'avatar' => $user->avatar,
            'role' => $user->role instanceof Role ? $user->role->value : (string) $user->role,
            'initials' => $initials,
        ];

        session(['user' => $userPayload]);

        return response()->json([
            'success' => true,
            'user' => $userPayload,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request)
    {
        $sanctumUser = auth('sanctum')->user();
        $token = $sanctumUser?->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('beranda');
    }
}
