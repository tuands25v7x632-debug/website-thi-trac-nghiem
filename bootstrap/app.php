<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin' => App\Http\Middleware\AdminOnly::class, 'active' => App\Http\Middleware\ActiveAccount::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })->withExceptions(function (Exceptions $exceptions) {
        // Laravel tự định dạng JSON cho fetch yêu cầu application/json.
    })->create();
