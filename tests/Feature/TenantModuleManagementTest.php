<?php

namespace Tests\Feature;

use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\AdminModules;
use Database\Seeders\TenantModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_add_and_edit_modules_for_a_colony(): void
    {
        $superAdmin = SuperAdmin::create([
            'name' => 'Module Platform Admin',
            'email' => 'modules-platform@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);
        $this->actingAs($superAdmin, 'superadmin');
        $tenant = Tenant::query()->findOrFail(1);
        $module = TenantModule::query()
            ->where('tenant_id', $tenant->id)
            ->where('name', 'expenses')
            ->firstOrFail();

        $this->get(route('superadmin.modules.index', ['tenant_id' => $tenant->id]))
            ->assertOk()
            ->assertSee('Module Management')
            ->assertSee('Expenses');
        $this->put(route('superadmin.modules.update', $module->id), [
            'tenant_id' => $tenant->id,
            'status' => 'inactive',
        ])->assertRedirect(route('superadmin.modules.index', ['tenant_id' => $tenant->id]));

        $this->assertDatabaseHas('modules', [
            'id' => $module->id,
            'tenant_id' => $tenant->id,
            'name' => 'expenses',
            'status' => 'inactive',
        ]);

        $module->delete();
        $this->post(route('superadmin.modules.store'), [
            'tenant_id' => $tenant->id,
            'name' => 'expenses',
            'status' => 'active',
        ])->assertRedirect(route('superadmin.modules.index', ['tenant_id' => $tenant->id]));
        $this->assertDatabaseHas('modules', [
            'tenant_id' => $tenant->id,
            'name' => 'expenses',
            'status' => 'active',
        ]);
    }

    public function test_disabled_modules_are_hidden_and_unavailable_to_tenant_admin(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'module-tenant-admin@example.test',
            'password' => 'tenant-admin-password',
        ]);
        TenantModule::query()
            ->where('tenant_id', $tenant->id)
            ->where('name', 'expenses')
            ->update(['status' => 'inactive']);

        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.dashboard'))
            ->assertOk()
            ->assertDontSee('Expenses');
        $this->get(route('tenantadmin.records', 'expenses'))->assertNotFound();
        $this->get(route('tenantadmin.records', 'complaints'))->assertOk();
    }

    public function test_new_colonies_and_seeder_include_every_default_module(): void
    {
        $tenant = Tenant::create([
            'name' => 'New Modules Colony',
            'slug' => 'new-modules-colony',
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('modules', count(AdminModules::all()) * 2);
        $this->assertDatabaseHas('modules', [
            'tenant_id' => $tenant->id,
            'name' => 'roles',
            'status' => 'active',
        ]);

        $this->seed(TenantModuleSeeder::class);
        $this->assertSame(
            count(AdminModules::all()),
            TenantModule::query()->where('tenant_id', $tenant->id)->count()
        );
    }

    public function test_inactive_modules_are_hidden_and_blocked_for_colony_users(): void
    {
        $resident = User::create([
            'name' => 'Module Test Resident',
            'mobile' => '9898989898',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);

        TenantModule::query()
            ->where('tenant_id', 1)
            ->where('name', 'expenses')
            ->update(['status' => 'inactive']);

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('expenses.index'))
            ->assertSee(route('events.index'));

        $this->get(route('expenses.index'))->assertNotFound();
        $this->get(route('events.index'))->assertOk();
    }
}
