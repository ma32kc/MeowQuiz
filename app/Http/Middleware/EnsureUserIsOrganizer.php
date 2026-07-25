<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOrganizer
{
    /**
     * Allow only organizers to access quiz management / hosting routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isOrganizer(), 403, 'Доступно только организаторам');

        return $next($request);
    }
}
