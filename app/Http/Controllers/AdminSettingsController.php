<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use App\Models\Concerns\TenantScope;
use App\Models\Tenant;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function index(Request $request, SuperAdminRepository $repository): View
    {
        $tenant = $this->tenantFor($request);
        $dashboard = $repository->dashboard($tenant?->id);

        return view('admin.settings', $dashboard + [
            'modules' => $tenant ? $repository->enabledModules((int) $tenant->id) : $repository->modules(),
            'tenant' => $tenant,
            'tenants' => $request->routeIs('superadmin.*')
                ? Tenant::query()->orderBy('name')->get()
                : collect(),
            'bankDetails' => $tenant
                ? BankDetail::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest()->get()
                : collect(),
            'isSuperAdmin' => $request->routeIs('superadmin.*'),
            'selectedTenant' => $tenant?->id,
        ]);
    }

    public function updateTenant(Request $request): RedirectResponse
    {
        $tenant = $this->tenantFor($request);
        abort_unless($tenant, 422, 'Select a colony before saving settings.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:191', Rule::unique('tenants', 'email')->ignore($tenant->id)],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'colony_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $oldImages = [];
        foreach (['colony_image', 'logo'] as $imageField) {
            if ($request->hasFile($imageField)) {
                $oldImages[] = $tenant->{$imageField};
                $validated[$imageField] = $request->file($imageField)->store('tenant-settings', 'public');
            }
        }

        $tenant->update($validated);

        foreach ($oldImages as $oldImage) {
            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        return $this->settingsRedirect($request, $tenant, 'Colony settings saved.');
    }

    public function storeBank(Request $request): RedirectResponse
    {
        $tenant = $this->tenantFor($request);
        abort_unless($tenant, 422, 'Select a colony before adding bank details.');
        $validated = $this->validateBank($request);
        $validated['tenant_id'] = $tenant->id;
        $validated['qr_code_photo'] = $request->file('qr_code_photo')
            ? $request->file('qr_code_photo')->store('bank-qr-codes', 'public')
            : null;

        BankDetail::create($validated);

        return $this->settingsRedirect($request, $tenant, 'Bank details added.');
    }

    public function updateBank(Request $request, int $bankDetail): RedirectResponse
    {
        $tenant = $this->tenantFor($request);
        abort_unless($tenant, 422, 'Select a colony before updating bank details.');
        $bank = BankDetail::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->findOrFail($bankDetail);
        $validated = $this->validateBank($request);
        $oldQrCode = $bank->qr_code_photo;

        if ($request->hasFile('qr_code_photo')) {
            $validated['qr_code_photo'] = $request->file('qr_code_photo')->store('bank-qr-codes', 'public');
        } elseif ($request->boolean('remove_qr_code')) {
            $validated['qr_code_photo'] = null;
        }

        $bank->update($validated);

        if ($oldQrCode && $bank->qr_code_photo !== $oldQrCode) {
            Storage::disk('public')->delete($oldQrCode);
        }

        return $this->settingsRedirect($request, $tenant, 'Bank details updated.');
    }

    public function destroyBank(Request $request, int $bankDetail): RedirectResponse
    {
        $tenant = $this->tenantFor($request);
        abort_unless($tenant, 422, 'Select a colony before deleting bank details.');
        $bank = BankDetail::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->findOrFail($bankDetail);
        $qrCode = $bank->qr_code_photo;
        $bank->delete();

        if ($qrCode) {
            Storage::disk('public')->delete($qrCode);
        }

        return $this->settingsRedirect($request, $tenant, 'Bank details deleted.');
    }

    private function tenantFor(Request $request): ?Tenant
    {
        if ($request->routeIs('tenantadmin.*')) {
            $tenantAdmin = Auth::guard('tenant')->user();
            abort_unless($tenantAdmin, 401);

            return Tenant::query()->findOrFail($tenantAdmin->getAuthIdentifier());
        }

        abort_unless(Auth::guard('superadmin')->check(), 403);
        $validated = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
        ]);

        return isset($validated['tenant_id'])
            ? Tenant::query()->findOrFail($validated['tenant_id'])
            : null;
    }

    private function validateBank(Request $request): array
    {
        return $request->validate([
            'bank_account_name' => ['required', 'string', 'max:150'],
            'bank' => ['required', 'string', 'max:150'],
            'bank_account_no' => ['required', 'string', 'max:50'],
            'ifsc_no' => ['required', 'string', 'max:20'],
            'qr_code_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_qr_code' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function settingsRedirect(Request $request, Tenant $tenant, string $message): RedirectResponse
    {
        $tenantAdmin = $request->routeIs('tenantadmin.*');

        return redirect()->route(
            $tenantAdmin ? 'tenantadmin.settings.index' : 'superadmin.settings.index',
            $tenantAdmin ? [] : ['tenant_id' => $tenant->id]
        )->with('status', $message);
    }
}
