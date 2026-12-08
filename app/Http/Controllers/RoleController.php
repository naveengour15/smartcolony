<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Manage roles'), 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $roles = Role::query()
            ->when($searchTerm !== '', fn ($q) => $q->where('name', 'like', "%{$searchTerm}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('roles.index', compact('roles', 'filters'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Manage roles'), 403);

        $validated = $request->validate([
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
        $name = trim($validated['name']);

        if (Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages([
                'name' => 'This role name already exists in the colony.',
            ]);
        }

        Role::create([
            'name' => $name,
            'color' => $validated['color'],
            'permissions' => array_values(array_unique($validated['permissions'])),
        ]);

        return back()->with('toast', $name.' role created');
    }

    public function update(Request $request, Role $role)
    {
        abort_unless(Auth::user()->canPermission('Manage roles'), 403);
        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(Role::PERMISSIONS)],
        ]);
        $role->update(['permissions' => array_values(array_unique($validated['permissions']))]);

        return back()->with('toast', $role->name.' permissions updated');
    }
}
