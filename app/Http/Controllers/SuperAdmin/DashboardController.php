<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SuperAdminRepository $repository): View
    {
        $validated = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'tenant_per_page' => ['nullable', 'integer', 'in:10,20,50,100,200,500,1000'],
            'tenant_q' => ['nullable', 'string', 'max:100'],
            'tenant_status' => ['nullable', 'in:active,inactive'],
        ]);
        $selectedTenant = isset($validated['tenant_id']) ? (int) $validated['tenant_id'] : null;
        $tenantRecordsQuery = Tenant::query()
            ->when($validated['tenant_q'] ?? null, fn ($query, $term) => $query->where(function ($search) use ($term) {
                $search->where('name', 'like', '%'.$term.'%')
                    ->orWhere('domain', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%');
            }))
            ->when($validated['tenant_status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'));

        return view('superadmin.dashboard', $repository->dashboard($selectedTenant) + [
            'modules' => $selectedTenant ? $repository->enabledModules($selectedTenant) : $repository->modules(),
            'tenants' => Tenant::query()->orderBy('name')->get(),
            'tenantPerPage' => (int) ($validated['tenant_per_page'] ?? 10),
            'tenantRecords' => $tenantRecordsQuery->orderBy('name')->paginate(
                (int) ($validated['tenant_per_page'] ?? 10),
                ['*'],
                'tenant_page'
            )->withQueryString(),
            'tenantFilters' => [
                'q' => $validated['tenant_q'] ?? '',
                'status' => $validated['tenant_status'] ?? '',
            ],
            'selectedTenant' => $selectedTenant,
        ]);
    }
}
