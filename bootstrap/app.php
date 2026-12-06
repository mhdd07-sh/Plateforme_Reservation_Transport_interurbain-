<?php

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
    ->withMiddleware(function (Middleware $middleware) {
    
    $middleware->trustProxies(at: env('APP_ENV') === 'local' ? '*' : null);
    $middleware->web(append: [
            \App\Http\Middleware\ForcerChangementMotDePasse::class,
        ]);
    $middleware->alias([
        'role' => \App\Http\Middleware\RoleMiddleware::class,
        'transporteur.valide' => \App\Http\Middleware\TransporteurValide::class,
        'verified' => \App\Http\Middleware\EmailVerifie::class,
    ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
