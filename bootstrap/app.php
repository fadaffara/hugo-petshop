<?php

use App\Http\Middleware\CancelOverdueReservations;
use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di Vercel, HTTPS berhenti di proxy. Tanpa ini link CSS dan form menjadi http://.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Yang sudah login lalu membuka /login atau /register diarahkan ke beranda sesuai role-nya.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->role === User::ROLE_ADMIN
            ? route('admin.dashboard')
            : route('dashboard'));

        // Paling depan, supaya reservasi dari URL sudah dibaca dengan status terbarunya.
        $middleware->web(prepend: [CancelOverdueReservations::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
