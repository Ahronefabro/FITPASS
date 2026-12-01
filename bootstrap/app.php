<?php

use App\Auth\Portal;
use App\Http\Middleware\EnsurePortalAccess;
use App\Http\Middleware\NoStoreCache;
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
        $middleware->alias([
            'portal' => EnsurePortalAccess::class,
        ]);

        // A phone keeps a tab open for hours and restores it from memory, by
        // which time the session (and the CSRF token in the page) has expired.
        // Logging out with that stale token answered 419 "Page Expired", so it
        // took a second tap, or Back and a reload, to sign out. Signing out
        // needs no forgery protection: the worst a forged request can do is
        // sign someone out.
        $middleware->validateCsrfTokens(except: ['logout']);

        // Pages are never kept by the browser, so Back after signing out asks
        // the server again and lands on the sign-in instead of a portal page.
        $middleware->web(append: [NoStoreCache::class]);

        // One sign-in page for everyone.
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Someone already signed in belongs on their own portal's home.
        $middleware->redirectUsersTo(
            fn (Request $request) => route(Portal::homeRoute(Portal::forRole($request->user()?->role)))
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The mobile app reads every answer as json, errors included.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
