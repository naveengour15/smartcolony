<?php

namespace App\Http\Middleware;

use App\Models\Concerns\TenantContext;
use App\Models\TenantModule;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleName): Response
    {
        $tenantId = TenantContext::id() ?? Auth::user()?->tenant_id;

        abort_unless(TenantModule::isEnabledForTenant($tenantId ? (int) $tenantId : null, $moduleName), 404);

        return $next($request);
    }
}
