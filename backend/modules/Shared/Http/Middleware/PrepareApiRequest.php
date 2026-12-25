<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every answer is JSON in the language the client asked for. */
final class PrepareApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        /** @var list<string> $supported */
        $supported = config('app.supported_locales');
        $locale = $request->hasHeader('Accept-Language') ? $request->getPreferredLanguage($supported) : null;
        app()->setLocale($locale ?? config('app.locale'));

        $response = $next($request);
        $response->headers->set('Content-Language', app()->getLocale());
        $response->setVary('Accept-Language', false);

        return $response;
    }
}
