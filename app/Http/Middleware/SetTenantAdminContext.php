<?php

namespace App\Http\Middleware;

use App\Models\Concerns\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenantAdminContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $previousTenantId = TenantContext::id();
        $tenant = Auth::guard('tenant')->user();

        abort_unless($tenant, 401);

        TenantContext::set((int) $tenant->getAuthIdentifier());

        try {
            return $next($request);
        } finally {
            TenantContext::set($previousTenantId);
        }
    }
}
