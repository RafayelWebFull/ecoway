<?php

use App\Exceptions\ErrorMessageException;
use App\Http\Middleware\CheckUserBlockMiddleware;
use App\Http\Middleware\EnsureUserHasNoRole;
use App\Http\Middleware\LogoutIfBlockedMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->use([
            HandleCors::class,
        ]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'check_user_block' => CheckUserBlockMiddleware::class,
            'logout_if_blocked' => LogoutIfBlockedMiddleware::class,
            'no-roles' => EnsureUserHasNoRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ErrorMessageException $e, $request) {
            return response()->json([
                'errors' => $e->errors,
            ], 422);
        });
    })
    ->create();
