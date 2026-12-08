<?php

namespace App\Http\Controllers\TenantAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SuperAdminRepository $repository): View
    {
        $tenant = Auth::guard('tenant')->user();
        $tenantId = (int) $tenant->getAuthIdentifier();

        return view('tenantadmin.dashboard', $repository->dashboard($tenantId) + [
            'modules' => $repository->enabledModules($tenantId),
            'tenants' => Tenant::query()->whereKey($tenantId)->get(),
            'selectedTenant' => $tenantId,
            'tenant' => $tenant,
        ]);
    }
}
