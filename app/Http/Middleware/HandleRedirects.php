<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalizes public URLs and sends old root-level post URLs to current slugs.
 *
 * A published post can reclaim its slug. Otherwise, a stored match on a
 * root-level URL returns a permanent 301 and keeps the original query string.
 * Safe requests with a trailing slash also return a permanent redirect without
 * that slash. Other paths continue unchanged.
 */
class HandleRedirects
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next) : Response
    {
        $path = trim($request->path(), '/');

        if (
            '' !== $path
            && ! str_contains($path, '/')
            && ($redirect = Redirect::query()->where('from', $path)->first())
            && ! Post::query()->published()->where('slug', $path)->exists()
        ) {
            $target = '/' . ltrim($redirect->to, '/');

            if ($request->getQueryString()) {
                $target .= '?' . $request->getQueryString();
            }

            return redirect($target, status: 301);
        }

        $pathInfo = $request->getPathInfo();

        if ($request->isMethodSafe() && '/' !== $pathInfo && str_ends_with($pathInfo, '/')) {
            $target = rtrim($pathInfo, '/');

            if ($request->getQueryString()) {
                $target .= '?' . $request->getQueryString();
            }

            return redirect($target, status: 301);
        }

        return $next($request);
    }
}
