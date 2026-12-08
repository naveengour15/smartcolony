<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModulesController extends Controller
{
    public function index(Request $request, SuperAdminRepository $repository): View
    {
        $validated = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
        ]);
        $selectedTenant = isset($validated['tenant_id']) ? (int) $validated['tenant_id'] : null;
        $modules = $repository->modules();
        $entries = $selectedTenant
            ? TenantModule::query()->where('tenant_id', $selectedTenant)->get()->keyBy('name')
            : collect();

        return view('superadmin.modules', [
            'modules' => $modules,
            'tenants' => Tenant::query()->orderBy('name')->get(),
            'selectedTenant' => $selectedTenant,
            'entries' => $entries,
            'availableModules' => array_diff_key($modules, $entries->all()),
        ]);
    }

    public function store(Request $request, SuperAdminRepository $repository): RedirectResponse
    {
        $modules = $repository->modules();
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'name' => [
                'required',
                'string',
                Rule::in(array_keys($modules)),
                Rule::unique('modules', 'name')->where('tenant_id', $request->input('tenant_id')),
            ],
        ]);
        TenantModule::query()->create($validated);

        return redirect()->route('superadmin.modules.index', ['tenant_id' => $validated['tenant_id']])
            ->with('status', $modules[$validated['name']]['label'].' module added for the selected colony.');
    }

    public function update(Request $request, int $moduleEntry): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $entry = TenantModule::query()
            ->where('tenant_id', $validated['tenant_id'])
            ->findOrFail($moduleEntry);
        $entry->update(['status' => $validated['status']]);

        return redirect()->route('superadmin.modules.index', ['tenant_id' => $validated['tenant_id']])
            ->with('status', 'Module status updated successfully.');
    }
}
