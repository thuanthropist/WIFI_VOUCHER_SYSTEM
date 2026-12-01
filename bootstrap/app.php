<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // The control center has its own login; everything else uses the business login.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('super', 'super/*') ? route('super.login') : route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->is('super', 'super/*') ? route('super.dashboard') : route('admin.dashboard'));

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'tenant' => \App\Http\Middleware\SetCurrentTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
