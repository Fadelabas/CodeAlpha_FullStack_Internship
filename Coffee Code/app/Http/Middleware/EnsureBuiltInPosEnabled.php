<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBuiltInPosEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('features.built_in_pos'), 404);

        return $next($request);
    }
}
