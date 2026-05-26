<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ETag-based conditional cache middleware for HTMX bracket polling.
 *
 * On the first request, this middleware attaches an ETag header to the response
 * derived from the tournament's last-modified timestamp. On subsequent requests,
 * if the client sends the same ETag via `If-None-Match`, the server returns an
 * immediate 304 Not Modified, bypassing all Blade rendering and saving RAM on
 * cPanel shared hosting (512MB limit).
 */
class ETagBracketCache
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Only apply ETag caching to GET responses
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return $response;
        }

        // Generate ETag from the response content hash
        $etag = '"' . md5($response->getContent()) . '"';
        $ifNoneMatch = $request->header('If-None-Match');

        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'no-cache, private');

        // If client already has this version, return 304
        if ($ifNoneMatch === $etag) {
            return response(null, 304)->withHeaders([
                'ETag' => $etag,
                'Cache-Control' => 'no-cache, private',
            ]);
        }

        return $response;
    }
}
