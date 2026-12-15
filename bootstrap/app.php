<?php

use App\Http\Middleware\EnsureBusinessIsVerified;
use App\Http\Middleware\EnsureBusinessOwnerHasProfile;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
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
        // Render mengakhiri TLS lalu meneruskan permintaan sebagai HTTP.
        // Header X-Forwarded-Proto harus dipercaya supaya URL yang dihasilkan tetap https.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
            'business.profile' => EnsureBusinessOwnerHasProfile::class,
            'business.verified' => EnsureBusinessIsVerified::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));

        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            if (! $user instanceof User) {
                return route('landing');
            }

            return route($user->homeRouteName());
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
