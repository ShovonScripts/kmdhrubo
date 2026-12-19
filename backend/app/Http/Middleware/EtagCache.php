<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EtagCache
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $response;
        }

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content)) {
            return $response;
        }

        $etag = '"'.sha1($content).'"';
        $response->setEtag($etag);
        $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=60, stale-while-revalidate=300');

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
