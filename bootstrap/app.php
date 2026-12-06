<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureMemberAuthenticated;
use App\Http\Middleware\EnsurePartnerAuthenticated;
use App\Http\Middleware\LogActivityMiddleware;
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
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'webhooks/midtrans',
        ]);

        $middleware->web(append: [
            LogActivityMiddleware::class,
        ]);

        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
            'partner.auth' => EnsurePartnerAuthenticated::class,
            'member.auth' => EnsureMemberAuthenticated::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('member.login'));
        $middleware->redirectUsersTo(fn () => route('catalog.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
