<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (!$user || !in_array($user->role?->value, $roles, true)) {
            return ApiResponse::error(
                'Akses ditolak: Anda tidak memiliki izin untuk resource ini.',
                null,
                403
            );
        }

        return $next($request);
    }
}
