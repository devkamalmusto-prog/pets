<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Modules\Control\Http\Middleware\GuardPlatform;
use Modules\Identity\Http\Middleware\EnsureAccountVerified;
use Modules\Shared\Http\ApiExceptionRenderer;
use Modules\Shared\Http\Middleware\PrepareApiRequest;
use Modules\Shared\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(PrepareApiRequest::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->throttleApi('api', redis: false);
        $middleware->api(append: [GuardPlatform::class]);
        // Live validation: any endpoint validates one field at a time with its own FormRequest.
        $middleware->api(append: [HandlePrecognitiveRequests::class]);
        $middleware->alias(['account.verified' => EnsureAccountVerified::class]);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
