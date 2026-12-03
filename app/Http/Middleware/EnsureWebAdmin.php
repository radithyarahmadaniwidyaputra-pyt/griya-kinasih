<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login', ['redirect' => $request->fullUrl()]);
        }

        if (Auth::user()->role !== Role::ADMIN) {
            return redirect()->route('beranda')
                ->with('error', 'Akses ditolak. Halaman ini khusus Admin Griya Kinasih.');
        }

        return $next($request);
    }
}
