<?php

use App\Services\ApiResponseService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            \App\Http\Middleware\ConvertCamelCaseToSnakeCase::class,
        ]);

        $middleware->throttleApi('api');

        $middleware->alias([
            'access.token' => \App\Http\Middleware\EnsureAccessToken::class,
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'customer' => \App\Http\Middleware\EnsureCustomer::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->is('api/*')) {
                $errors = collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $key) => [Str::camel($key) => $messages])
                    ->all();

                return app(ApiResponseService::class)->error(
                    'Validation failed.',
                    ['errors' => $errors],
                    422,
                );
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return app(ApiResponseService::class)->error(
                    $exception->getMessage() ?: 'Unauthenticated.',
                    null,
                    401,
                );
            }
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if ($request->is('api/*')) {
                $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;

                return app(ApiResponseService::class)->error(
                    'Too many requests. Please try again later.',
                    $retryAfter !== null ? ['retryAfter' => (int) $retryAfter] : null,
                    429,
                );
            }
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($request->is('api/*')) {
                return app(ApiResponseService::class)->error(
                    $exception->getMessage() ?: 'An error occurred.',
                    null,
                    $exception->getStatusCode(),
                );
            }
        });
    })->create();
