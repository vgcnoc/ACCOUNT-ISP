<?php

use App\Accounting\InputError;
use App\Http\Middleware\BrowserHeaders;
use App\Http\Middleware\LoadWorkspace;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [BrowserHeaders::class, LoadWorkspace::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(InputError::class);
        $exceptions->render(function (InputError $error, Request $request) {
            return response()->view('errors.input', ['message' => $error->getMessage()], 400);
        });
    })->create();
