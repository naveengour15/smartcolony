<?php

namespace App\Http\Controllers;

use App\Models\Concerns\TenantContext;
use App\Models\SmartUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SmartCityController extends Controller
{
    public function index()
    {
        $tenantId = TenantContext::id() ?? Auth::user()?->tenant_id;
        SmartUtility::seedDefaultsForTenant($tenantId ? (int) $tenantId : null);

        $utilities = SmartUtility::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $canManage = $this->canManage();

        return view('smart.index', compact('utilities', 'canManage'));
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        SmartUtility::create([
            'label' => trim($validated['label']),
            'status' => trim($validated['status']),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => ((int) SmartUtility::query()->max('sort_order')) + 1,
            'updated_by' => Auth::id(),
        ]);

        return back()->with('toast', 'Smart utility node added');
    }

    public function update(Request $request, SmartUtility $utility)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $utility->update([
            'label' => trim($validated['label']),
            'status' => trim($validated['status']),
            'is_active' => (bool) $validated['is_active'],
            'updated_by' => Auth::id(),
        ]);

        return back()->with('toast', $utility->label.' updated');
    }

    public function toggle(SmartUtility $utility)
    {
        $this->authorizeManage();

        $utility->update([
            'is_active' => ! $utility->is_active,
            'updated_by' => Auth::id(),
        ]);

        return back()->with('toast', $utility->label.' turned '.($utility->is_active ? 'ON' : 'OFF'));
    }

    public function destroy(SmartUtility $utility)
    {
        $this->authorizeManage();

        $label = $utility->label;
        $utility->delete();

        return back()->with('toast', $label.' removed');
    }

    protected function canManage(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return strtolower(trim($user->assignedRole?->name ?? '')) === 'president';
    }

    protected function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403);
    }
}
