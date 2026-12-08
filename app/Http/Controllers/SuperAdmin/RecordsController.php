<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Concerns\TenantScope;
use App\Models\Expense;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use App\Support\ExpenseData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecordsController extends Controller
{
    public function __invoke(Request $request, string $module, SuperAdminRepository $repository): View
    {
        $pageSizes = $request->validate([
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100,200,500,1000'],
            'role_per_page' => ['nullable', 'integer', 'in:10,20,50,100,200,500,1000'],
            'resident_per_page' => ['nullable', 'integer', 'in:10,20,50,100,200,500,1000'],
        ]);
        $validated = Auth::guard('tenant')->check()
            ? []
            : $request->validate(['tenant_id' => ['nullable', 'integer', 'exists:tenants,id']]);
        $modules = $repository->modules();
        abort_unless(isset($modules[$module]), 404);
        $selectedTenant = Auth::guard('tenant')->check()
            ? (int) Auth::guard('tenant')->id()
            : (isset($validated['tenant_id']) ? (int) $validated['tenant_id'] : null);
        if (Auth::guard('tenant')->check()) {
            $modules = $repository->enabledModules($selectedTenant);
            abort_unless(isset($modules[$module]), 404);
        }
        $tenants = Auth::guard('tenant')->check()
            ? Tenant::query()->whereKey($selectedTenant)->get()
            : Tenant::query()->orderBy('name')->get();
        $filterDefinitions = $repository->filterDefinitions()[$module] ?? [];
        $roleFilters = $module === 'roles' ? $request->validate([
            'role_name' => ['nullable', 'string', 'max:100'],
            'resident' => ['nullable', 'string', 'max:100'],
        ]) : [];
        $filterRules = [];
        foreach ($filterDefinitions as $field => $definition) {
            $filterRules[$field] = match ($definition['type']) {
                'select' => ['nullable', Rule::in(array_keys($definition['options']))],
                'date' => ['nullable', 'date'],
                default => ['nullable', 'string', 'max:100'],
            };
        }
        $filters = $request->validate($filterRules);

        if ($module === 'roles') {
            return view('superadmin.roles', [
                'moduleKey' => $module,
                'module' => $modules[$module],
                'modules' => $modules,
                'tenants' => $tenants,
                'selectedTenant' => $selectedTenant,
                'rolePerPage' => (int) ($pageSizes['role_per_page'] ?? 10),
                'residentPerPage' => (int) ($pageSizes['resident_per_page'] ?? 10),
                'roleFilters' => $roleFilters,
            ] + $repository->rolesWorkspace(
                $selectedTenant,
                (int) ($pageSizes['role_per_page'] ?? 10),
                (int) ($pageSizes['resident_per_page'] ?? 10),
                $roleFilters
            ));
        }

        return view('superadmin.records', [
            'moduleKey' => $module,
            'module' => $modules[$module],
            'modules' => $modules,
            'tenants' => $tenants,
            'selectedTenant' => $selectedTenant,
            'perPage' => (int) ($pageSizes['per_page'] ?? 10),
            'filters' => $filters,
            'filterDefinitions' => $filterDefinitions,
            'records' => $repository->records(
                $module,
                $selectedTenant,
                (int) ($pageSizes['per_page'] ?? 10),
                $filters
            ),
        ]);
    }

    public function create(Request $request, string $module, SuperAdminRepository $repository): View
    {
        $modules = $repository->modules();
        abort_unless(isset($modules[$module]) && $module !== 'roles', 404);
        $tenantAdmin = Auth::guard('tenant')->user();
        $validated = $tenantAdmin
            ? []
            : $request->validate(['tenant_id' => ['nullable', 'integer', 'exists:tenants,id']]);
        $selectedTenant = $tenantAdmin
            ? (int) $tenantAdmin->getAuthIdentifier()
            : (isset($validated['tenant_id']) ? (int) $validated['tenant_id'] : null);
        if ($tenantAdmin && $selectedTenant) {
            $modules = $repository->enabledModules($selectedTenant);
            abort_unless(isset($modules[$module]), 404);
        }
        $tenants = $tenantAdmin
            ? Tenant::query()->whereKey($selectedTenant)->get()
            : Tenant::query()->orderBy('name')->get();
        $record = $selectedTenant ? $repository->newRecord($module, $selectedTenant) : null;

        if ($module === 'expenses') {
            return view('superadmin.expenses-form', [
                'moduleKey' => $module,
                'module' => $modules[$module],
                'modules' => $modules,
                'tenants' => $tenants,
                'selectedTenant' => $selectedTenant,
                'expense' => null,
                'isTenantAdmin' => (bool) $tenantAdmin,
                'formAction' => route(($tenantAdmin ? 'tenantadmin' : 'superadmin').'.records.store', ['module' => $module]),
                'formMethod' => 'POST',
            ]);
        }

        return view('superadmin.records-create', [
            'moduleKey' => $module,
            'module' => $modules[$module],
            'modules' => $modules,
            'tenants' => $tenants,
            'selectedTenant' => $selectedTenant,
            'complaintResidents' => $module === 'complaints' && $selectedTenant
                ? User::withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $selectedTenant)
                    ->where('role', 'resident')
                    ->where('status', 'approved')
                    ->orderBy('name')
                    ->get()
                : collect(),
            'fields' => $record ? $repository->editableFields($module, $record) : [],
            'isTenantAdmin' => (bool) $tenantAdmin,
        ]);
    }

    public function store(Request $request, string $module, SuperAdminRepository $repository): RedirectResponse
    {
        $modules = $repository->modules();
        abort_unless(isset($modules[$module]) && $module !== 'roles', 404);
        $tenantAdmin = Auth::guard('tenant')->user();
        $tenantContext = $request->validate([
            'tenant_id' => $tenantAdmin
                ? ['prohibited']
                : ['required', 'integer', 'exists:tenants,id'],
        ]);
        $tenantId = $tenantAdmin
            ? (int) $tenantAdmin->getAuthIdentifier()
            : (int) $tenantContext['tenant_id'];
        $this->abortIfTenantModuleDisabled($repository, (bool) $tenantAdmin, $tenantId, $module);

        if ($module === 'expenses') {
            $expense = new Expense;
            $expense->tenant_id = $tenantId;
            $attributes = ExpenseData::validate($request);
            $attributes['bill_photo'] = $request->file('bill_photo')
                ? $request->file('bill_photo')->store('expense-bills', 'public')
                : null;
            $attributes['created_by_name'] = Auth::guard('superadmin')->user()?->name
                ?? Auth::guard('tenant')->user()?->email;
            $expense->fill($attributes);
            $expense->save();

            return redirect()->route($tenantAdmin ? 'tenantadmin.records' : 'superadmin.records', array_filter([
                'module' => $module,
                'tenant_id' => $tenantAdmin ? null : $tenantId,
            ], static fn ($value) => $value !== null))
                ->with('status', $modules[$module]['label'].' record created successfully.');
        }

        $record = $repository->newRecord($module, $tenantId);
        $validated = $request->validate($repository->createRules($module, $record));
        if ($module === 'complaints') {
            $validated = $request->validate([
                'user_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')
                        ->where('tenant_id', $tenantId)
                        ->where('role', 'resident')
                        ->where('status', 'approved'),
                ],
            ]) + $validated;
        }
        if ($module === 'complaints' && $request->hasFile('image')) {
            $request->validate([
                'image' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ]);
            $validated['image_path'] = $request->file('image')->store('complaint-images', 'public');
        }
        $repository->createRecord($record, $validated);

        return redirect()->route($tenantAdmin ? 'tenantadmin.records' : 'superadmin.records', array_filter([
            'module' => $module,
            'tenant_id' => $tenantAdmin ? null : $tenantId,
        ], static fn ($value) => $value !== null))
            ->with('status', $modules[$module]['label'].' record created successfully.');
    }

    public function edit(Request $request, string $module, int $record, SuperAdminRepository $repository): View
    {
        abort_if($module === 'complaints', 404);
        $validated = Auth::guard('tenant')->check()
            ? []
            : $request->validate(['tenant_id' => ['nullable', 'integer', 'exists:tenants,id']]);
        $modules = $repository->modules();
        abort_unless(isset($modules[$module]), 404);
        $selectedTenant = Auth::guard('tenant')->check()
            ? (int) Auth::guard('tenant')->id()
            : (isset($validated['tenant_id']) ? (int) $validated['tenant_id'] : null);
        if (Auth::guard('tenant')->check()) {
            $modules = $repository->enabledModules($selectedTenant);
            abort_unless(isset($modules[$module]), 404);
        }
        $model = $repository->recordForEdit($module, $record, $selectedTenant);

        if ($module === 'expenses') {
            $selectedTenant = (int) $model->tenant_id;
            $tenantAdmin = Auth::guard('tenant')->check();

            return view('superadmin.expenses-form', [
                'moduleKey' => $module,
                'module' => $modules[$module],
                'modules' => $modules,
                'tenants' => $tenantAdmin
                    ? Tenant::query()->whereKey($selectedTenant)->get()
                    : Tenant::query()->orderBy('name')->get(),
                'selectedTenant' => $selectedTenant,
                'expense' => $model,
                'isTenantAdmin' => $tenantAdmin,
                'formAction' => route(($tenantAdmin ? 'tenantadmin' : 'superadmin').'.records.update', array_filter([
                    'module' => $module,
                    'record' => $model->getKey(),
                    'tenant_id' => $tenantAdmin ? null : $selectedTenant,
                ], static fn ($value) => $value !== null)),
                'formMethod' => 'PATCH',
            ]);
        }

        return view('superadmin.records-edit', [
            'moduleKey' => $module,
            'module' => $modules[$module],
            'modules' => $modules,
            'tenants' => Auth::guard('tenant')->check()
                ? Tenant::query()->whereKey($selectedTenant)->get()
                : Tenant::query()->orderBy('name')->get(),
            'selectedTenant' => $selectedTenant,
            'record' => $model,
            'fields' => $repository->editableFields($module, $model),
        ]);
    }

    public function update(Request $request, string $module, int $record, SuperAdminRepository $repository): RedirectResponse
    {
        abort_if($module === 'complaints', 404);
        $validatedContext = Auth::guard('tenant')->check()
            ? []
            : $request->validate(['tenant_id' => ['nullable', 'integer', 'exists:tenants,id']]);
        $selectedTenant = Auth::guard('tenant')->check()
            ? (int) Auth::guard('tenant')->id()
            : (isset($validatedContext['tenant_id']) ? (int) $validatedContext['tenant_id'] : null);
        $this->abortIfTenantModuleDisabled(
            $repository,
            (bool) Auth::guard('tenant')->check(),
            (int) Auth::guard('tenant')->id(),
            $module
        );
        $model = $repository->recordForEdit($module, $record, $selectedTenant);

        if ($module === 'expenses') {
            /** @var Expense $model */
            $attributes = ExpenseData::validate($request);
            $previousBillPhoto = $model->bill_photo;

            if ($request->hasFile('bill_photo')) {
                $attributes['bill_photo'] = $request->file('bill_photo')->store('expense-bills', 'public');
            }

            if ($request->boolean('remove_bill_photo') && ! $request->hasFile('bill_photo')) {
                $attributes['bill_photo'] = null;
            }

            $model->update($attributes);

            if ($previousBillPhoto && $model->bill_photo !== $previousBillPhoto) {
                Storage::disk('public')->delete($previousBillPhoto);
            }

            return redirect()->route(Auth::guard('tenant')->check() ? 'tenantadmin.records' : 'superadmin.records', array_filter([
                'module' => $module,
                'tenant_id' => Auth::guard('tenant')->check() ? null : $model->tenant_id,
            ], static fn ($value) => $value !== null))
                ->with('status', $repository->modules()[$module]['label'].' record updated successfully.');
        }

        $validated = $request->validate($repository->updateRules($module, $model));
        $repository->updateRecord($model, $validated);

        return redirect()->route(Auth::guard('tenant')->check() ? 'tenantadmin.records' : 'superadmin.records', array_filter([
            'module' => $module,
            'tenant_id' => Auth::guard('tenant')->check() ? null : $selectedTenant,
        ], static fn ($value) => $value !== null))
            ->with('status', $this->modulesLabel($repository, $module).' record updated successfully.');
    }

    public function updateComplaintStatus(Request $request, int $record, SuperAdminRepository $repository): RedirectResponse
    {
        $tenantAdmin = Auth::guard('tenant')->check();
        $validatedContext = $tenantAdmin
            ? []
            : $request->validate(['tenant_id' => ['required', 'integer', 'exists:tenants,id']]);
        $tenantId = $tenantAdmin
            ? (int) Auth::guard('tenant')->id()
            : (int) $validatedContext['tenant_id'];
        $this->abortIfTenantModuleDisabled($repository, $tenantAdmin, $tenantId, 'complaints');
        $validated = $request->validate([
            'status' => ['required', 'in:pending,progress,resolved'],
            'admin_remark' => ['nullable', 'string', 'max:1000'],
        ]);
        $complaint = $repository->recordForEdit('complaints', $record, $tenantId);
        $complaint->forceFill($validated)->save();

        return redirect()->route($tenantAdmin ? 'tenantadmin.records' : 'superadmin.records', array_filter([
            'module' => 'complaints',
            'tenant_id' => $tenantAdmin ? null : $tenantId,
        ], static fn ($value) => $value !== null))
            ->with('status', 'Complaint status and remark updated successfully.');
    }

    private function modulesLabel(SuperAdminRepository $repository, string $module): string
    {
        return $repository->modules()[$module]['label'];
    }

    private function abortIfTenantModuleDisabled(
        SuperAdminRepository $repository,
        bool $tenantAdmin,
        int $tenantId,
        string $module
    ): void {
        if ($tenantAdmin) {
            abort_unless($repository->isModuleEnabled($tenantId, $module), 404);
        }
    }
}
