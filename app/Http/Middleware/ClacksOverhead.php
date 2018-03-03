<?php

namespace App\Http\Middleware;

use Closure;

class ClacksOverhead
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Clacks-Overhead', 'GNU Terry Pratchett');

        return $response;
    }
}
