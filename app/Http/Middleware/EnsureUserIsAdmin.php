<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 404 instead of 403 ("forbidden"): a customer shouldn't learn that an admin area exists.
        // "?->" makes it safe when nobody is logged in (null), which also gives a 404.
        abort_unless($request->user()?->is_admin, 404);

        return $next($request);
    }
}
