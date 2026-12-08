<?php

namespace Tests\Feature;

use App\Models\BankDetail;
use App\Models\Concerns\TenantContext;
use App\Models\Concerns\TenantScope;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::set(1);
        Storage::fake('public');
    }

    public function test_tenant_admin_can_update_colony_settings_and_manage_bank_details(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'colony@example.test',
            'password' => 'tenant-admin-password',
        ]);

        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.settings.index'))
            ->assertOk()
            ->assertSee('Tenant Settings')
            ->assertSee('Bank Account Name');

        $this->put(route('tenantadmin.settings.tenant.update'), [
            'name' => 'Updated Colony',
            'contact' => '9876543210',
            'email' => 'updated@example.test',
            'registration_no' => 'REG-001',
            'state' => 'Rajasthan',
            'city' => 'Jaipur',
            'pincode' => '302001',
            'address' => 'Main road',
            'latitude' => '26.9124000',
            'longitude' => '75.7873000',
            'colony_image' => UploadedFile::fake()->image('colony.jpg'),
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect(route('tenantadmin.settings.index'));

        $tenant->refresh();
        $this->assertSame('9876543210', $tenant->contact);
        $this->assertSame('REG-001', $tenant->registration_no);
        $this->assertEquals(26.9124, (float) $tenant->latitude);
        $this->assertTrue(Storage::disk('public')->exists($tenant->colony_image));
        $this->assertTrue(Storage::disk('public')->exists($tenant->logo));

        $this->post(route('tenantadmin.settings.banks.store'), [
            'bank_account_name' => 'Updated Colony Society',
            'bank' => 'State Bank',
            'bank_account_no' => '1234567890',
            'ifsc_no' => 'SBIN0001234',
            'qr_code_photo' => UploadedFile::fake()->image('qr.png'),
            'status' => 'active',
        ])->assertRedirect(route('tenantadmin.settings.index'));

        $bank = BankDetail::query()->firstOrFail();
        $this->assertSame($tenant->id, $bank->tenant_id);
        $this->assertSame('active', $bank->status);
        $this->assertTrue(Storage::disk('public')->exists($bank->qr_code_photo));

        $this->put(route('tenantadmin.settings.banks.update', $bank), [
            'bank_account_name' => 'Updated Society',
            'bank' => 'Punjab National Bank',
            'bank_account_no' => '9988776655',
            'ifsc_no' => 'PUNB0001234',
            'status' => 'inactive',
            'remove_qr_code' => '1',
        ])->assertRedirect(route('tenantadmin.settings.index'));

        $bank->refresh();
        $this->assertSame('Updated Society', $bank->bank_account_name);
        $this->assertSame('inactive', $bank->status);
        $this->assertNull($bank->qr_code_photo);

        $this->delete(route('tenantadmin.settings.banks.destroy', $bank))
            ->assertRedirect(route('tenantadmin.settings.index'));
        $this->assertDatabaseMissing('bank_details', ['id' => $bank->id]);
    }

    public function test_superadmin_can_manage_selected_tenant_settings_and_other_tenant_bank_accounts_are_isolated(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $otherTenant = Tenant::create([
            'name' => 'Other Colony',
            'slug' => 'other-colony',
            'domain' => 'other-colony.example.test',
            'is_active' => true,
        ]);
        $superAdmin = SuperAdmin::create([
            'name' => 'Platform admin',
            'email' => 'platform@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin, 'superadmin')
            ->get(route('superadmin.settings.index'))
            ->assertOk()
            ->assertSee('Select colony')
            ->assertSee('Settings')
            ->assertSee(route('superadmin.settings.index'));
        $this->get(route('superadmin.settings.index', ['tenant_id' => $otherTenant->id]))
            ->assertOk()
            ->assertSee('Other Colony');
        $this->put(route('superadmin.settings.tenant.update'), [
            'tenant_id' => $otherTenant->id,
            'name' => 'Configured Other Colony',
            'contact' => '9123456780',
            'email' => 'other@example.test',
            'registration_no' => 'REG-OTHER',
            'state' => 'Gujarat',
            'city' => 'Ahmedabad',
            'pincode' => '380001',
            'address' => 'Other address',
            'latitude' => '23.0225000',
            'longitude' => '72.5714000',
        ])->assertRedirect(route('superadmin.settings.index', ['tenant_id' => $otherTenant->id]));

        $this->post(route('superadmin.settings.banks.store'), [
            'tenant_id' => $otherTenant->id,
            'bank_account_name' => 'Other Colony',
            'bank' => 'Union Bank',
            'bank_account_no' => '1122334455',
            'ifsc_no' => 'UBIN0001234',
            'status' => 'active',
        ])->assertRedirect(route('superadmin.settings.index', ['tenant_id' => $otherTenant->id]));

        $bank = BankDetail::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame($otherTenant->id, $bank->tenant_id);

        $this->delete(route('superadmin.settings.banks.destroy', [
            'bankDetail' => $bank->id,
            'tenant_id' => $tenant->id,
        ]))->assertNotFound();
        $this->assertDatabaseHas('bank_details', ['id' => $bank->id]);

        $this->assertTrue(Schema::hasColumns('tenants', [
            'contact', 'email', 'colony_image', 'logo', 'registration_no',
            'state', 'city', 'pincode', 'address', 'latitude', 'longitude',
        ]));
        $this->assertTrue(Schema::hasColumns('bank_details', [
            'tenant_id', 'bank_account_name', 'bank', 'bank_account_no',
            'ifsc_no', 'qr_code_photo', 'status', 'created_at', 'updated_at',
        ]));
    }
}
