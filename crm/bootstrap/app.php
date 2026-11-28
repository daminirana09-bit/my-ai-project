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
        // A value too long or too large for the database (or a wrong date): back to the form with a clear
        // message instead of an error page. Still written to the log so it can be fixed.
        $exceptions->render(function (\Illuminate\Database\QueryException $e, Request $request) {
            $state = (string) ($e->errorInfo[0] ?? (preg_match('/SQLSTATE\[(\w+)\]/', $e->getMessage(), $m) ? $m[1] : $e->getCode()));
            if (! in_array($state, ['22001', '22003', '22007', '22008', 'HY000'], true) || $request->isMethod('GET') || $request->expectsJson()
                || ($state === 'HY000' && ! preg_match('/too long|out of range|Incorrect (date|datetime|decimal|integer)/i', $e->getMessage()))) {
                return null;
            }

            return redirect()->back()->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->withErrors(['form' => __('One of the values is too long or too large. Please shorten it and save again.')]);
        });
    })->create();
