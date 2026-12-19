<?php

declare(strict_types=1);

use App\Http\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\EtagCache;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            $apiDomain = config('kmdhrubo.domains.api');

            $route = Route::middleware('api')->prefix('api/v1');

            if (is_string($apiDomain) && $apiDomain !== '') {
                $route->domain($apiDomain);
            }

            $route->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->api(prepend: [
            RequestId::class,
            ForceJson::class,
        ]);

        $middleware->api(append: [
            EtagCache::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            return app(ApiExceptionRenderer::class)->render($e, $request);
        });
    })->create();
