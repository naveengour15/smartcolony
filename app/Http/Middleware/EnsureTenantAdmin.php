<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Auth::guard('tenant')->user();

        if (! $tenant || ! $tenant->is_active) {
            Auth::guard('tenant')->logout();

            return redirect()->route('tenantadmin.login')
                ->withErrors(['email' => 'Tenant administrator access is not active.']);
        }

        return $next($request);
    }
}
