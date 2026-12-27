<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSessionVersion;
use App\Http\Middleware\EnsureStockPermission;
use App\Http\Middleware\EnsureSubmenuPermission;
use App\Http\Middleware\IpsProtection;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(IpsProtection::class);
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'is_admin' => IsAdmin::class,
            'module.enabled' => EnsureModuleEnabled::class,
            'role' => EnsureRole::class,
            'session.version' => EnsureSessionVersion::class,
            'stock.permission' => EnsureStockPermission::class,
            'submenu' => EnsureSubmenuPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
