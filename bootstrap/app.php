<?php

use App\Http\Middleware\RequestContext;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Written by resources/js/theme.js, so it cannot be encrypted.
        $middleware->encryptCookies(except: ['theme']);
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->appendToGroup('web', RequestContext::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (QueryException $exception): void {
            // MySQL 1213 = deadlock, 1205 = lock wait timeout; SQLSTATE 40001 = serialization failure.
            if (in_array($exception->errorInfo[1] ?? null, [1213, 1205], true) || $exception->getCode() === '40001') {
                Log::warning('db.deadlock', ['mysql_code' => $exception->errorInfo[1] ?? null]);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
