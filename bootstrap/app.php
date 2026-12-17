<?php

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureWebAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function ($middleware) {
        $middleware->alias([
            'role' => CheckRole::class,
            'web.admin' => EnsureWebAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ApiException $e) {
            return ApiResponse::error(
                $e->getMessage(),
                $e->getData(),
                $e->getStatus()
            );
        });

        // Samakan format error bawaan Laravel dengan ApiResponse untuk route api/*
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Validasi gagal.', $e->errors(), 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Tidak terautentikasi.', null, 401);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Resource tidak ditemukan.', null, 404);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $msg = $e->getMessage();
                if (!$msg || $msg === 'This action is unauthorized.') {
                    $msg = 'Anda tidak memiliki izin untuk melakukan tindakan ini.';
                }
                return ApiResponse::error($msg, null, 403);
            }
        });
    })->create();
