<?php

use App\Exceptions\ErrorFilter;
use App\Http\Middleware\AuthMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['auth' => AuthMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $originalException = $e->getPrevious() ?: $e;

            return match (true) {
                $e instanceof ErrorFilter => $e->render(),
                $e instanceof AuthenticationException => ErrorFilter::unauthorized()->render(),
                $e instanceof ValidationException => ErrorFilter::badRequestModel($e->errors())->render(),
                $originalException instanceof ModelNotFoundException => ErrorFilter::resourceNotFound()->render(),
                $e instanceof NotFoundHttpException => ErrorFilter::routeNotFound()->render(),
                $e instanceof MethodNotAllowedHttpException => ErrorFilter::routeNotFound()->render(),
                default => ErrorFilter::internalServerError(
                    app()->hasDebugModeEnabled() ? $e->getMessage() : null
                )->render(),
            };
        });
    })->create();
