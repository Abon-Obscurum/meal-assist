<?php

use Domain\Shared\IncompatibleUnits;
use Domain\Shared\InvalidOperation;
use Domain\Shared\NotFound;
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
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Fachliche Fehler auf HTTP-Status abbilden
        $exceptions->render(fn (NotFound $e) => response()->json(['message' => $e->getMessage()], 404));
        $exceptions->render(fn (InvalidOperation|IncompatibleUnits $e) => response()->json(['message' => $e->getMessage()], 422));
    })->create();
