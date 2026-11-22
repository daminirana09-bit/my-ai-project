<?php

use App\Http\Middleware\AllowedIps;
use App\Http\Middleware\EnsureSetupDone;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            \Illuminate\Support\Facades\Route::middleware([\Illuminate\Routing\Middleware\SubstituteBindings::class])->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [AllowedIps::class], append: [SecurityHeaders::class, EnsureSetupDone::class, SetUserLocale::class, \App\Http\Middleware\ForcePasswordChange::class, \App\Http\Middleware\DownloadsAreNotPages::class, \App\Http\Middleware\EnforceLicence::class, \App\Http\Middleware\KeepHrOutOfSales::class]);
        $middleware->alias(['role' => RequireRole::class, 'throttle' => \App\Http\Middleware\ThrottlePerRoute::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
