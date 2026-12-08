<?php

namespace App\Http\Middleware;

use App\Models\Concerns\TenantContext;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSuperAdminTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $previousTenantId = TenantContext::id();
        $tenantParameter = $request->route('tenant');
        $tenantId = $tenantParameter instanceof Tenant
            ? (int) $tenantParameter->getKey()
            : (int) $tenantParameter;

        abort_unless($tenantId > 0 && Tenant::query()->whereKey($tenantId)->exists(), 404);

        TenantContext::set($tenantId);

        try {
            return $next($request);
        } finally {
            TenantContext::set($previousTenantId);
        }
    }
}
