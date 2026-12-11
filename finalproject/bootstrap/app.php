<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
  ->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    $middleware->redirectGuestsTo('/login');
    $middleware->alias([
        'account.email' => \App\Http\Middleware\NormalizeAccountEmail::class,
        'admin' => \App\Http\Middleware\EnsureAdmin::class,
        'user' => \App\Http\Middleware\EnsureUser::class,
        'locale' => \App\Http\Middleware\SetLocale::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // QueryException messages interpolate bindings, including private report fields.
        $exceptions->report(function (\Illuminate\Database\QueryException $error) {
            \Illuminate\Support\Facades\Log::error('Database operation failed', [
                'connection' => $error->getConnectionName(),
                'sqlstate' => $error->getCode(),
            ]);
        })->stop();
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
