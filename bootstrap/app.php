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
        $middleware->validateCsrfTokens(except: [
            'boeking/*/betaling-webhook',
            'webhook/lead/*',
            // Login-loze klant-design-tool: beveiligd door de onraadbare public_token in de URL,
            // niet door CSRF. Voorkomt 419 "netwerkfout" bij o.a. logo/element uploaden wanneer
            // de pagina lang openstaat (verlopen/niet-matchende csrf-token).
            'boeking/*/ontwerp-tool/*',
        ]);

        // Booth-API: machine-to-machine authenticatie per token
        $middleware->alias([
            'auth.booth' => \App\Http\Middleware\AuthenticateBooth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
