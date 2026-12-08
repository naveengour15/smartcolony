<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Concerns\TenantScope;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RolesController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $tenantAdmin = Auth::guard('tenant')->user();
        $validated = $request->validate([
            'tenant_id' => $tenantAdmin ? ['prohibited'] : ['required', 'integer', 'exists:tenants,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (mb_strtolower(trim($value)) === 'resident') {
                        $fail('Resident is the built-in base permission role and cannot be replaced.');
                    }
                },
            ],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(Role::PERMISSIONS)],
        ]);
        $tenantId = $tenantAdmin ? (int) $tenantAdmin->getAuthIdentifier() : (int) $validated['tenant_id'];

        $duplicate = Role::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($validated['name']))])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'This role name already exists in the selected colony.',
            ]);
        }

        $role = new Role([
            'name' => trim($validated['name']),
            'color' => $validated['color'],
            'permissions' => array_values(array_unique($validated['permissions'])),
        ]);
        $role->tenant_id = $tenantId;
        $role->save();

        return redirect()->route($this->recordsRoute(), [
            'module' => 'roles',
            'tenant_id' => $tenantAdmin ? null : $role->tenant_id,
        ])->with('status', 'Role created for the selected colony.');
    }

    public function update(Request $request, int $role): RedirectResponse
    {
        $tenantAdmin = Auth::guard('tenant')->user();
        $validated = $request->validate([
            'tenant_id' => $tenantAdmin ? ['prohibited'] : ['required', 'integer', 'exists:tenants,id'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(Role::PERMISSIONS)],
        ]);
        $tenantId = $tenantAdmin ? (int) $tenantAdmin->getAuthIdentifier() : (int) $validated['tenant_id'];

        $roleModel = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->findOrFail($role);

        $roleModel->update(['permissions' => array_values(array_unique($validated['permissions']))]);

        return redirect()->route($this->recordsRoute(), [
            'module' => 'roles',
            'tenant_id' => $tenantAdmin ? null : $tenantId,
        ])->with('status', $roleModel->name.' permissions updated.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $tenantAdmin = Auth::guard('tenant')->user();
        $validated = $request->validate([
            'tenant_id' => $tenantAdmin ? ['prohibited'] : ['required', 'integer', 'exists:tenants,id'],
            'role_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where('tenant_id', $tenantAdmin?->getAuthIdentifier() ?? $request->input('tenant_id')),
            ],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('tenant_id', $tenantAdmin?->getAuthIdentifier() ?? $request->input('tenant_id'))
                    ->where('role', 'resident'),
            ],
        ]);
        $tenantId = $tenantAdmin ? (int) $tenantAdmin->getAuthIdentifier() : (int) $validated['tenant_id'];

        DB::transaction(function () use ($validated, $tenantId): void {
            User::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('role', 'resident')
                ->whereIn('id', $validated['user_ids'])
                ->update(['role_id' => $validated['role_id']]);
        });

        $message = $validated['role_id']
            ? 'Role assigned to the selected colony residents.'
            : 'Additional role removed; Resident permissions remain for all users.';

        return redirect()->route($this->recordsRoute(), [
            'module' => 'roles',
            'tenant_id' => $tenantAdmin ? null : $tenantId,
        ])->with('status', $message);
    }

    private function recordsRoute(): string
    {
        return Auth::guard('tenant')->check() ? 'tenantadmin.records' : 'superadmin.records';
    }
}
