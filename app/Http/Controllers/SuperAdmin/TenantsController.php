<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantsController extends Controller
{
    public function toggleStatus(Tenant $tenant, SuperAdminRepository $repository): RedirectResponse
    {
        $tenant = $repository->toggleTenantStatus($tenant);
        $status = $tenant->is_active ? 'activated' : 'deactivated';

        return redirect()->route('superadmin.dashboard')
            ->with('status', $tenant->name.' login access '.$status.'.');
    }

    public function store(Request $request, SuperAdminRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:191', 'unique:tenants,slug'],
            'email' => ['required', 'email', 'max:191', 'unique:tenants,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'colony_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'domain' => [
                'nullable',
                'string',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',
                Rule::unique('tenants', 'domain'),
            ],
        ]);

        if ($request->hasFile('colony_image')) {
            $validated['colony_image'] = $request->file('colony_image')->store('colony-images', 'public');
        } else {
            unset($validated['colony_image']);
        }

        $validated['domain'] = isset($validated['domain']) ? strtolower($validated['domain']) : null;
        unset($validated['password_confirmation']);
        $repository->createTenant($validated);

        return redirect()->route('superadmin.dashboard')->with('status', 'Colony tenant created successfully.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('tenants', 'email')->ignore($tenant->id)],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'colony_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'domain' => [
                'nullable',
                'string',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',
                Rule::unique('tenants', 'domain')->ignore($tenant->id),
            ],
        ]);

        if ($request->hasFile('colony_image')) {
            $validated['colony_image'] = $request->file('colony_image')->store('colony-images', 'public');
        } else {
            unset($validated['colony_image']);
        }

        $validated['domain'] = isset($validated['domain']) ? strtolower($validated['domain']) : null;
        unset($validated['password_confirmation']);
        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $tenant->update($validated);

        return redirect()->route('superadmin.dashboard')->with('status', $tenant->name.' tenant details updated.');
    }
}
