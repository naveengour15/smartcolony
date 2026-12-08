<?php

namespace App\Http\Middleware;

use App\Models\Concerns\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, \Closure $next): Response
    {
        if (! Schema::hasTable('tenants')) {
            return $next($request);
        }

        $isActive = DB::table('tenants')
            ->where('id', TenantContext::id())
            ->value('is_active');

        abort_unless($isActive, 403, 'Login and colony access are currently disabled for this colony.');

        return $next($request);
    }
}
