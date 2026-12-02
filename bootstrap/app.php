<?php

use App\Http\Middleware\EnsureApproved;
use App\Http\Middleware\EnsureStaffTwoFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Portal;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class, EnsureStaffTwoFactor::class, \App\Http\Middleware\AuthorizeStaffScreen::class]);
        // Gateways are servers, not browsers: they cannot send a CSRF token. Their signatures are checked instead.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        $middleware->alias([
            'approved' => EnsureApproved::class,
            'role' => \App\Http\Middleware\StaffRole::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => Portal::loginPath(Portal::fromPath($request->path())));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            return response()->view('errors.upload-too-large', [], 413);
        });
    })->create();
