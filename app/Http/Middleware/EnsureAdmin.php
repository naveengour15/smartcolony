<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->canPermission('Manage residents')) {
            abort(403, 'Only society admins can access this page.');
        }

        return $next($request);
    }
}
