<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Concerns\TenantContext;
use App\Models\Concerns\TenantScope;
use App\Models\Role;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantAndSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::set(null);
    }

    public function test_colony_models_are_scoped_and_allow_duplicate_mobile_in_another_tenant(): void
    {
        $secondTenant = Tenant::create([
            'name' => 'Second Colony',
            'slug' => 'second-colony',
            'domain' => 'second.example.test',
            'is_active' => true,
        ]);

        TenantContext::set(1);
        $firstResident = User::create([
            'name' => 'First Resident',
            'mobile' => '9812345678',
            'password' => 'password',
            'role' => 'resident',
        ]);

        TenantContext::set($secondTenant->id);
        $secondResident = User::create([
            'name' => 'Second Resident',
            'mobile' => '9812345678',
            'password' => 'password',
            'role' => 'resident',
        ]);

        $this->assertSame(1, $firstResident->tenant_id);
        $this->assertSame($secondTenant->id, $secondResident->tenant_id);
        $this->assertSame([$secondResident->id], User::query()->pluck('id')->all());
        $this->assertCount(2, User::withoutGlobalScope(TenantScope::class)->get());
    }

    public function test_resident_permissions_control_colony_module_access(): void
    {
        TenantContext::set(1);
        $baseRole = Role::query()->where('name', 'Resident')->firstOrFail();
        $this->assertContains('View residents', $baseRole->permissions);
        $complaintManagerRole = new Role([
            'name' => 'Complaint Manager',
            'color' => '#2255AA',
            'permissions' => ['Manage complaints'],
        ]);
        $complaintManagerRole->tenant_id = 1;
        $complaintManagerRole->save();

        $manager = User::create([
            'name' => 'Complaint Manager',
            'mobile' => '9812345601',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        $manager->role_id = $complaintManagerRole->id;
        $manager->save();
        $resident = User::create([
            'name' => 'Regular Resident',
            'mobile' => '9812345602',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        $firstComplaint = Complaint::create([
            'user_id' => $manager->id,
            'category' => 'other',
            'title' => 'Manager complaint',
            'status' => 'pending',
        ]);
        $secondComplaint = Complaint::create([
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Other resident complaint',
            'status' => 'pending',
        ]);
        $this->assertContains('Manage complaints', $manager->effectivePermissions());
        $this->assertNotContains('Manage complaints', $resident->effectivePermissions());

        $this->actingAs($resident)
            ->get(route('residents.index'))
            ->assertOk();
        $this->get(route('events.create'))->assertForbidden();

        $this->actingAs($resident)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Other resident complaint')
            ->assertSee('Manager complaint');
        $this->patch(route('complaints.status', $firstComplaint), ['status' => 'resolved'])
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Manager complaint')
            ->assertSee('Other resident complaint');
        $this->get(route('events.create'))->assertForbidden();
        $this->patch(route('complaints.status', $secondComplaint), ['status' => 'resolved'])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Complaint marked resolved');
        $this->assertDatabaseHas('complaints', [
            'id' => $secondComplaint->id,
            'status' => 'resolved',
        ]);
    }

    public function test_every_colony_data_table_has_a_tenant_id_column(): void
    {
        $this->assertTrue(Schema::hasColumns('tenants', [
            'email', 'password', 'remember_token', 'state', 'city', 'pincode',
            'address', 'colony_image', 'created_at',
        ]));

        foreach ([
            'users', 'maintenance_bills', 'complaints', 'visitors', 'notices',
            'events', 'event_organisers', 'event_rsvps', 'event_payments',
            'parking_slots', 'service_providers', 'community_posts',
            'complaint_messages', 'community_comments', 'community_poll_votes',
            'healthcare_contacts', 'job_posts', 'roles', 'expenses',
        ] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'tenant_id'), $table.' is missing tenant_id');
        }
    }

    public function test_tenant_domain_selects_the_correct_colony_for_resident_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Second Colony',
            'slug' => 'second-colony',
            'domain' => 'second.example.test',
            'is_active' => true,
        ]);

        TenantContext::set($tenant->id);
        User::create([
            'name' => 'Second Tenant Resident',
            'mobile' => '9811111111',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        TenantContext::set(1);

        $this->post('http://second.example.test/login', [
            'mobile' => '9811111111',
            'password' => 'resident-password',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame($tenant->id, auth()->guard('web')->user()->tenant_id);
    }

    public function test_super_admin_can_sign_in_and_view_records_from_every_tenant(): void
    {
        $secondTenant = Tenant::create([
            'name' => 'Second Colony',
            'slug' => 'second-colony',
            'domain' => 'second.example.test',
            'is_active' => true,
        ]);
        $residentRole = new Role([
            'name' => 'Resident',
            'color' => '#5B6472',
            'permissions' => ['View residents'],
        ]);
        $residentRole->tenant_id = $secondTenant->id;
        $residentRole->save();

        TenantContext::set($secondTenant->id);
        User::create([
            'name' => 'Resident From Another Colony',
            'mobile' => '9898765432',
            'password' => 'password',
            'role' => 'resident',
            'status' => 'approved',
        ]);

        config([
            'superadmin.name' => 'Platform Admin',
            'superadmin.email' => 'platform-admin@example.test',
            'superadmin.password' => 'a-very-strong-password',
        ]);
        $this->seed(SuperAdminSeeder::class);
        $superAdmin = SuperAdmin::query()->where('email', 'platform-admin@example.test')->firstOrFail();

        $this->get(route('superadmin.login'))->assertOk()->assertSee('Super-admin sign in');

        $this->post(route('superadmin.login.attempt'), [
            'email' => 'platform-admin@example.test',
            'password' => 'a-very-strong-password',
        ])->assertRedirect(route('superadmin.dashboard'));

        $this->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('All modules');

        $this->post(route('superadmin.tenants.store'), [
            'name' => 'Third Colony',
            'slug' => 'third-colony',
            'domain' => 'third.example.test',
            'email' => 'third-admin@example.test',
            'password' => 'third-colony-strong-password',
            'password_confirmation' => 'third-colony-strong-password',
        ])->assertRedirect(route('superadmin.dashboard'));

        $this->assertDatabaseHas('tenants', [
            'slug' => 'third-colony',
            'domain' => 'third.example.test',
            'email' => 'third-admin@example.test',
        ]);

        $this->get(route('superadmin.records.edit', [
            'module' => 'users',
            'record' => User::withoutGlobalScope(TenantScope::class)
                ->where('mobile', '9898765432')
                ->value('id'),
            'tenant_id' => $secondTenant->id,
        ]))
            ->assertOk()
            ->assertSee('Resident From Another Colony');

        $this->patch(route('superadmin.records.update', [
            'module' => 'users',
            'record' => User::withoutGlobalScope(TenantScope::class)
                ->where('mobile', '9898765432')
                ->value('id'),
        ]), [
            'tenant_id' => $secondTenant->id,
            'name' => 'Updated Colony Resident',
            'mobile' => '9898765432',
            'email' => null,
            'role' => 'resident',
            'house_no' => null,
            'block' => null,
            'alt_phone' => null,
            'dob' => null,
            'members_count' => null,
            'address' => null,
            'photo_path' => null,
            'status' => 'approved',
            'card_no' => null,
            'member_since' => null,
        ])->assertRedirect(route('superadmin.records', [
            'module' => 'users',
            'tenant_id' => $secondTenant->id,
        ]));

        $this->assertDatabaseHas('users', [
            'name' => 'Updated Colony Resident',
            'tenant_id' => $secondTenant->id,
        ]);

        $this->post(route('superadmin.roles.store'), [
            'tenant_id' => $secondTenant->id,
            'name' => 'Colony Moderator',
            'color' => '#2255AA',
            'permissions' => ['Manage complaints', 'Post notices'],
        ])->assertRedirect(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => $secondTenant->id,
        ]));

        $moderatorRole = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $secondTenant->id)
            ->where('name', 'Colony Moderator')
            ->firstOrFail();
        $resident = User::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $secondTenant->id)
            ->where('mobile', '9898765432')
            ->firstOrFail();

        $this->post(route('superadmin.roles.assign'), [
            'tenant_id' => $secondTenant->id,
            'role_id' => $moderatorRole->id,
            'user_ids' => [$resident->id],
        ])->assertRedirect(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => $secondTenant->id,
        ]));
        $resident->refresh();
        $this->assertSame($moderatorRole->id, $resident->role_id);
        $this->assertContains('View residents', $resident->effectivePermissions());
        $this->assertContains('Manage complaints', $resident->effectivePermissions());

        $residentRole = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $secondTenant->id)
            ->where('name', 'Resident')
            ->firstOrFail();
        $this->patch(route('superadmin.roles.update', $residentRole), [
            'tenant_id' => $secondTenant->id,
            'permissions' => ['View residents', 'View reports'],
        ])->assertRedirect(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => $secondTenant->id,
        ]));
        $this->assertContains('View reports', $resident->fresh()->effectivePermissions());

        $this->patch(route('superadmin.tenants.toggle-status', $secondTenant))
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertDatabaseHas('tenants', ['id' => $secondTenant->id, 'is_active' => false]);

        $this->get('http://second.example.test/login')->assertForbidden();

        $this->get(route('superadmin.dashboard'))->assertOk();
        $this->patch(route('superadmin.tenants.toggle-status', $secondTenant))
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertDatabaseHas('tenants', ['id' => $secondTenant->id, 'is_active' => true]);

        $loginResponse = $this->post('http://second.example.test/login', [
            'mobile' => '9898765432',
            'password' => 'password',
        ]);
        $loginResponse->assertRedirect();
        $this->assertSame($secondTenant->id, auth()->guard('web')->user()->tenant_id);

        $this->get(route('superadmin.records', 'users'))
            ->assertOk()
            ->assertSee('Updated Colony Resident');

        $this->assertNotNull($superAdmin->fresh());
    }

    public function test_tenant_admin_can_only_view_and_update_its_own_colony(): void
    {
        $firstTenant = Tenant::query()->findOrFail(1);
        $firstTenant->update([
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ]);
        $secondTenant = Tenant::create([
            'name' => 'Second Colony',
            'slug' => 'second-colony',
            'domain' => 'second.example.test',
            'email' => 'second-admin@example.test',
            'password' => 'second-colony-strong-password',
            'is_active' => true,
        ]);

        TenantContext::set(1);
        $firstResident = User::create([
            'name' => 'First Colony Resident',
            'mobile' => '9812222222',
            'email' => 'first.resident@example.test',
            'email_verified_at' => now(),
            'house_no' => 'A-101',
            'members_count' => 4,
            'dob' => '1990-05-16',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        $firstResident->forceFill(['email_verified_at' => now()])->save();
        User::create([
            'name' => 'Unverified Colony Resident',
            'mobile' => '9812222223',
            'email' => 'unverified.resident@example.test',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        TenantContext::set($secondTenant->id);
        $secondResident = User::create([
            'name' => 'Second Colony Resident',
            'mobile' => '9822222222',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        TenantContext::set(1);

        $this->get(route('tenantadmin.login'))->assertOk()->assertSee('Colony admin sign in');
        $this->post(route('tenantadmin.login.attempt'), [
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ])->assertRedirect(route('tenantadmin.dashboard'));

        $this->get(route('tenantadmin.dashboard'))
            ->assertOk()
            ->assertSee('Shingapore Radhakunj')
            ->assertDontSee('Second Colony Resident');

        $this->get(route('tenantadmin.records', 'roles'))
            ->assertOk()
            ->assertSee('Assign role to residents')
            ->assertDontSee('Second Colony');

        $this->post(route('tenantadmin.roles.store'), [
            'name' => 'Colony Moderator',
            'color' => '#2255AA',
            'permissions' => ['Manage complaints'],
        ])->assertRedirect(route('tenantadmin.records', 'roles'));
        $moderatorRole = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', 1)
            ->where('name', 'Colony Moderator')
            ->firstOrFail();
        $residentRole = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', 1)
            ->where('name', 'Resident')
            ->firstOrFail();

        $this->patch(route('tenantadmin.roles.update', $residentRole), [
            'permissions' => ['View residents', 'View reports'],
        ])->assertRedirect(route('tenantadmin.records', 'roles'));
        $this->post(route('tenantadmin.roles.assign'), [
            'role_id' => $moderatorRole->id,
            'user_ids' => [$firstResident->id],
        ])->assertRedirect(route('tenantadmin.records', 'roles'));

        $firstResident->refresh();
        $this->assertSame($moderatorRole->id, $firstResident->role_id);
        $this->assertContains('View reports', $firstResident->effectivePermissions());
        $this->assertContains('Manage complaints', $firstResident->effectivePermissions());
        $this->assertNotContains('View reports', $secondResident->fresh()->effectivePermissions());

        $usersResponse = $this->get(route('tenantadmin.records', ['module' => 'users', 'tenant_id' => $secondTenant->id]))
            ->assertOk()
            ->assertSee('First Colony Resident')
            ->assertSee('first.resident@example.test')
            ->assertSee('Email verified')
            ->assertSee('unverified.resident@example.test')
            ->assertSee('Email not verified')
            ->assertSee('9812222222')
            ->assertSee('House A-101')
            ->assertSee('Members: 4')
            ->assertSee('DOB: 16 May 1990')
            ->assertSee('<th>S.No.</th>', false)
            ->assertDontSee('<th>id</th>', false)
            ->assertSee('<th>Resident</th>', false)
            ->assertDontSee('<th>email</th>', false)
            ->assertSee('<th>Created / updated</th>', false)
            ->assertDontSee('<th>address</th>', false)
            ->assertDontSee('<th>block</th>', false)
            ->assertDontSee('<th>alt phone</th>', false)
            ->assertDontSee('<th>member since</th>', false)
            ->assertDontSee('<th>photo path</th>', false)
            ->assertDontSee('<th>role id</th>', false)
            ->assertDontSee('<th>dob</th>', false)
            ->assertDontSee('<th>members count</th>', false)
            ->assertDontSee('<th>colony</th>', false)
            ->assertDontSee('Second Colony Resident');
        $this->assertMatchesRegularExpression(
            '/\d{2} [A-Z][a-z]{2} \d{4}, \d{2}:\d{2} [AP]M/',
            $usersResponse->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<th>S\.No\.<\/th>\s*<th>Resident<\/th>/',
            $usersResponse->getContent()
        );

        $this->patch(route('tenantadmin.records.update', [
            'module' => 'users',
            'record' => $secondResident->id,
        ]), [
            'name' => 'Cross-tenant update attempt',
            'email' => null,
            'mobile' => '9822222222',
            'role' => 'resident',
            'status' => 'approved',
            'tenant_id' => $secondTenant->id,
        ])->assertNotFound();

        $this->patch(route('tenantadmin.records.update', [
            'module' => 'users',
            'record' => $firstResident->id,
        ]), [
            'name' => 'Updated First Colony Resident',
            'email' => null,
            'mobile' => '9812222222',
            'role' => 'resident',
            'status' => 'approved',
            'house_no' => null,
            'block' => null,
            'alt_phone' => null,
            'dob' => null,
            'members_count' => null,
            'address' => null,
            'photo_path' => null,
            'card_no' => null,
            'member_since' => null,
            'tenant_id' => $secondTenant->id,
        ])->assertRedirect(route('tenantadmin.records', 'users'));

        $this->assertDatabaseHas('users', [
            'id' => $firstResident->id,
            'name' => 'Updated First Colony Resident',
            'tenant_id' => 1,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $secondResident->id,
            'name' => 'Second Colony Resident',
            'tenant_id' => $secondTenant->id,
        ]);
    }

    public function test_tenant_admin_users_records_are_paginated(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ]);

        TenantContext::set((int) $tenant->id);
        for ($number = 1; $number <= 26; $number++) {
            User::create([
                'name' => 'Resident '.$number,
                'mobile' => '980000'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'password' => 'resident-password',
                'role' => 'resident',
                'status' => 'approved',
            ]);
        }

        $this->post(route('tenantadmin.login.attempt'), [
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ])->assertRedirect(route('tenantadmin.dashboard'));

        $firstPage = $this->get(route('tenantadmin.records', 'users'))
            ->assertOk()
            ->assertSee('Entries per page')
            ->assertSee('Page 1 of 3')
            ->assertSee('<option value="10" selected>', false)
            ->assertSee('<option value="1000"', false)
            ->assertSee('<strong>Resident 26</strong>', false)
            ->assertDontSee('<strong>Resident 16</strong>', false);
        $this->assertMatchesRegularExpression('/Showing\s+1 to 10\s+of 26 records/', $firstPage->getContent());
        $secondPage = $this->get(route('tenantadmin.records', ['module' => 'users', 'page' => 2]))
            ->assertOk()
            ->assertSee('Page 2 of 3')
            ->assertSee('<strong>Resident 16</strong>', false)
            ->assertDontSee('<strong>Resident 26</strong>', false);
        $this->assertMatchesRegularExpression('/Showing\s+11 to 20\s+of 26 records/', $secondPage->getContent());
        $thirdPage = $this->get(route('tenantadmin.records', ['module' => 'users', 'page' => 3]))
            ->assertOk()
            ->assertSee('Page 3 of 3')
            ->assertSee('<strong>Resident 1</strong>', false)
            ->assertDontSee('<strong>Resident 26</strong>', false);
        $this->assertMatchesRegularExpression('/Showing\s+21 to 26\s+of 26 records/', $thirdPage->getContent());

        $this->get(route('tenantadmin.records', ['module' => 'users', 'per_page' => 20]))
            ->assertOk()
            ->assertSee('<option value="20" selected>', false)
            ->assertSee('Page 1 of 2')
            ->assertSee('<strong>Resident 7</strong>', false)
            ->assertDontSee('<strong>Resident 6</strong>', false);
    }

    public function test_tenant_admin_can_filter_users_by_name_mobile_house_status_and_role(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ]);

        TenantContext::set((int) $tenant->id);
        User::create([
            'name' => 'Neha Sharma',
            'mobile' => '9876543210',
            'house_no' => 'B-203',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
        User::create([
            'name' => 'Neha Sharma Pending',
            'mobile' => '9876543211',
            'house_no' => 'B-203',
            'password' => 'resident-password',
            'role' => 'resident',
            'status' => 'pending',
        ]);
        User::create([
            'name' => 'Neha Sharma Security',
            'mobile' => '9876543212',
            'house_no' => 'B-203',
            'password' => 'resident-password',
            'role' => 'security',
            'status' => 'approved',
        ]);

        $this->post(route('tenantadmin.login.attempt'), [
            'email' => 'ashoka-admin@example.test',
            'password' => 'ashoka-colony-strong-password',
        ])->assertRedirect(route('tenantadmin.dashboard'));

        $this->get(route('tenantadmin.records', [
            'module' => 'users',
            'name' => 'Neha',
            'mobile' => '6543',
            'house_no' => '203',
            'status' => 'approved',
            'role' => 'resident',
        ]))
            ->assertOk()
            ->assertSee('<strong>Neha Sharma</strong>', false)
            ->assertDontSee('<strong>Neha Sharma Pending</strong>', false)
            ->assertDontSee('<strong>Neha Sharma Security</strong>', false)
            ->assertSee('name="name" value="Neha"', false)
            ->assertSee('name="mobile" value="6543"', false)
            ->assertSee('name="house_no" value="203"', false)
            ->assertSee('<option value="approved" selected>', false)
            ->assertSee('<option value="resident" selected>', false)
            ->assertSee('Clear filters');
    }

    public function test_super_admin_colony_role_and_resident_lists_are_paginated(): void
    {
        for ($number = 1; $number <= 11; $number++) {
            Tenant::create([
                'name' => 'Pagination Colony '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'slug' => 'pagination-colony-'.$number,
                'is_active' => true,
            ]);

            $role = new Role([
                'name' => 'Pagination Role '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'color' => '#2255AA',
                'permissions' => ['View residents'],
            ]);
            $role->tenant_id = 1;
            $role->save();
        }

        TenantContext::set(1);
        for ($number = 1; $number <= 51; $number++) {
            User::create([
                'name' => 'Pagination Resident '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'mobile' => '970000'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'password' => 'resident-password',
                'role' => 'resident',
                'status' => 'approved',
            ]);
        }

        config([
            'superadmin.name' => 'Platform Admin',
            'superadmin.email' => 'platform-admin@example.test',
            'superadmin.password' => 'a-very-strong-password',
        ]);
        $this->seed(SuperAdminSeeder::class);
        $this->post(route('superadmin.login.attempt'), [
            'email' => 'platform-admin@example.test',
            'password' => 'a-very-strong-password',
        ])->assertRedirect(route('superadmin.dashboard'));

        $firstColonyPage = $this->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Entries per page')
            ->assertSee('<option value="10" selected>', false)
            ->assertSee('<option value="1000"', false)
            ->assertSee('<td>Pagination Colony 10</td>', false)
            ->assertSee('Page 1 of 2');
        $this->assertMatchesRegularExpression('/Showing\s+1 to 10\s+of 12 colonies/', $firstColonyPage->getContent());

        $this->get(route('superadmin.dashboard', ['tenant_page' => 2]))
            ->assertOk()
            ->assertSee('<td>Pagination Colony 11</td>', false)
            ->assertSee('<td>Shingapore Radhakunj</td>', false)
            ->assertDontSee('<td>Pagination Colony 01</td>', false)
            ->assertSee('Page 2 of 2');
        $tenantPageSizeTwenty = $this->get(route('superadmin.dashboard', ['tenant_per_page' => 20]))
            ->assertOk()
            ->assertSee('<option value="20" selected>', false);
        $this->assertMatchesRegularExpression('/Showing\s+1 to 12\s+of 12 colonies/', $tenantPageSizeTwenty->getContent());

        $firstRolePage = $this->get(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => 1,
        ]))
            ->assertOk()
            ->assertSee('Roles per page')
            ->assertSee('Residents per page')
            ->assertSee('<option value="10" selected>', false)
            ->assertSee('<option value="1000"', false)
            ->assertSee('<strong>Pagination Role 01</strong>', false)
            ->assertSee('Page 1 of 2');
        $this->assertMatchesRegularExpression('/Showing\s+1 to 10\s+of 12 roles/', $firstRolePage->getContent());
        $this->assertMatchesRegularExpression('/of 12 roles/', $firstRolePage->getContent());
        $this->assertMatchesRegularExpression('/of 51 residents/', $firstRolePage->getContent());

        $roleAndResidentPageSizeTwenty = $this->get(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => 1,
            'role_per_page' => 20,
            'resident_per_page' => 20,
        ]))
            ->assertOk()
            ->assertSee('<option value="20" selected>', false)
            ->assertSee('Page 1 of 3');
        $this->assertMatchesRegularExpression('/Showing\s+1 to 12\s+of 12 roles/', $roleAndResidentPageSizeTwenty->getContent());
        $this->assertMatchesRegularExpression('/Showing\s+1 to 20\s+of 51 residents/', $roleAndResidentPageSizeTwenty->getContent());

        $this->get(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => 1,
            'role_page' => 2,
        ]))
            ->assertOk()
            ->assertSee('<strong>Pagination Role 11</strong>', false)
            ->assertDontSee('<strong>Pagination Role 01</strong>', false)
            ->assertSee('Page 2 of 2');

        $this->get(route('superadmin.records', [
            'module' => 'roles',
            'tenant_id' => 1,
            'resident_page' => 2,
            'resident_per_page' => 50,
        ]))
            ->assertOk()
            ->assertSee('<td>Pagination Resident 51</td>', false)
            ->assertDontSee('<td>Pagination Resident 01</td>', false)
            ->assertSee('Page 2 of 2');
    }
}
