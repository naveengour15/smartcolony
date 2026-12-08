<?php

namespace App\Http\Middleware;

use App\Models\Concerns\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, \Closure $next): Response
    {
        $previousTenantId = TenantContext::id();

        if (! Schema::hasTable('tenants')) {
            TenantContext::set((int) config('tenancy.default_id', 1));

            try {
                return $next($request);
            } finally {
                TenantContext::set($previousTenantId);
            }
        }

        $tenant = DB::table('tenants')
            ->whereRaw('LOWER(domain) = ?', [strtolower($request->getHost())])
            ->first(['id', 'is_active']);

        TenantContext::set($tenant
            ? (int) $tenant->id
            : (int) config('tenancy.default_id', 1));

        try {
            return $next($request);
        } finally {
            TenantContext::set($previousTenantId);
        }
    }
}
