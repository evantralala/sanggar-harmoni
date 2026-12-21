<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: ['tiket/midtrans/notifikasi']);
        $middleware->encryptCookies(except: ['lang']);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->encryptCookies(except: ['locale']);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
    })
    ->withExceptions(function () {
    })
    ->create();
