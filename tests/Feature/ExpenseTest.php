<?php

namespace Tests\Feature;

use App\Models\Concerns\TenantContext;
use App\Models\Concerns\TenantScope;
use App\Models\Expense;
use App\Models\Role;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::set(1);
    }

    public function test_president_can_add_and_edit_expenses_but_cannot_delete_them(): void
    {
        $president = $this->user('president', '9811111201');
        $expense = $this->createExpense($president);

        $this->actingAs($president)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Lift repair')
            ->assertSee('Edit')
            ->assertDontSee('Delete');
        $this->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Add expense')
            ->assertSee('Bill Photo')
            ->assertSee('Items Detail')
            ->assertSee('Add more')
            ->assertSee('items[0][total_price]');
        $this->get(route('expenses.edit', $expense))->assertOk()->assertSee('Save changes');
        $this->get(route('expenses.index', ['to' => '2026-10-12']))
            ->assertOk()
            ->assertSee('Lift repair');

        $this->put(route('expenses.update', $expense), [
            'title' => 'Updated lift repair',
            'expense_date' => '2026-10-13',
            'description' => 'Annual service',
            'bill_no' => 'BILL-2026-10',
            'items' => [
                ['name' => 'Motor service', 'quantity' => '1', 'price' => '2400.50'],
            ],
        ])->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'title' => 'Updated lift repair',
            'amount' => '2400.50',
            'bill_no' => 'BILL-2026-10',
        ]);
        $this->assertEquals([
            ['name' => 'Motor service', 'quantity' => 1.0, 'price' => 2400.5, 'total_price' => 2400.5],
        ], $expense->fresh()->items_detail);

        $this->delete(route('expenses.destroy', $expense))->assertForbidden();
    }

    public function test_assigned_officer_roles_can_add_and_edit_expenses(): void
    {
        foreach (['Vice Precident', 'Koshadhyaksh'] as $index => $roleName) {
            $role = new Role([
                'name' => $roleName,
                'permissions' => [],
            ]);
            $role->tenant_id = 1;
            $role->save();

            $officer = $this->user('resident', '981111120'.($index + 2));
            $officer->role_id = $role->id;
            $officer->save();

            $this->actingAs($officer)
                ->post(route('expenses.store'), [
                    'title' => $roleName.' expense',
                    'expense_date' => '2026-10-12',
                    'items' => [
                        ['name' => 'Water pump service', 'quantity' => 2, 'price' => 625, 'total_price' => 1],
                    ],
                ])
                ->assertRedirect(route('expenses.index'));

            $this->assertDatabaseHas('expenses', [
                'tenant_id' => 1,
                'title' => $roleName.' expense',
                'created_by' => $officer->id,
                'amount' => 1250,
            ]);
        }
    }

    public function test_only_admin_and_superadmin_can_delete_expenses(): void
    {
        $expense = $this->createExpense($this->user('resident', '9811111204'));
        $admin = $this->user('admin', '9811111205');

        $this->actingAs($admin)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);

        $superAdminRole = new Role([
            'name' => 'Superadmin',
            'permissions' => [],
        ]);
        $superAdminRole->tenant_id = 1;
        $superAdminRole->save();
        $superAdmin = $this->user('resident', '9811111206');
        $superAdmin->role_id = $superAdminRole->id;
        $superAdmin->save();
        $secondExpense = $this->createExpense($superAdmin, 'Community garden');

        $this->actingAs($superAdmin)
            ->delete(route('expenses.destroy', $secondExpense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('expenses', ['id' => $secondExpense->id]);
    }

    public function test_residents_cannot_manage_expenses_and_tenant_scope_is_enforced(): void
    {
        $admin = $this->user('admin', '9811111207');
        $expense = $this->createExpense($admin, 'Tenant one expense');
        $resident = $this->user('resident', '9811111208');

        $this->actingAs($resident)
            ->post(route('expenses.store'), [
                'title' => 'Unauthorized expense',
                'expense_date' => '2026-10-12',
                'items' => [['name' => 'Item', 'quantity' => 1, 'price' => 100]],
            ])
            ->assertForbidden();
        $this->get(route('expenses.edit', $expense))->assertForbidden();

        $otherTenant = Tenant::create([
            'name' => 'Other Colony',
            'slug' => 'other-colony',
            'domain' => 'other-colony.example.test',
            'is_active' => true,
        ]);
        TenantContext::set($otherTenant->id);
        $otherAdmin = $this->user('admin', '9811111209');
        TenantContext::set(1);

        $this->actingAs($otherAdmin)
            ->get('http://other-colony.example.test/expenses/'.$expense->id.'/edit')
            ->assertNotFound();
    }

    public function test_expenses_are_available_in_superadmin_and_tenant_admin_sidebars(): void
    {
        Storage::fake('public');
        $tenant = Tenant::query()->findOrFail(1);
        SuperAdmin::create([
            'name' => 'Platform Admin',
            'email' => 'expenses-admin@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);

        $this->actingAs(SuperAdmin::firstOrFail(), 'superadmin')
            ->get(route('superadmin.records', ['module' => 'expenses', 'tenant_id' => $tenant->id]))
            ->assertOk()
            ->assertSee('Expenses')
            ->assertSee(route('superadmin.records', ['module' => 'expenses', 'tenant_id' => $tenant->id]));

        $this->get(route('superadmin.records.create', ['module' => 'expenses', 'tenant_id' => $tenant->id]))
            ->assertOk()
            ->assertSee('Bill Photo')
            ->assertSee('Items Detail')
            ->assertSee('Add more');
        $this->post(route('superadmin.records.store', 'expenses'), [
            'tenant_id' => $tenant->id,
            'title' => 'Super Admin expense',
            'expense_date' => '2026-10-14',
            'items' => [
                ['name' => 'Security light', 'quantity' => 3, 'price' => 200, 'total_price' => 1],
            ],
        ])->assertRedirect(route('superadmin.records', ['module' => 'expenses', 'tenant_id' => $tenant->id]));
        $superAdminExpense = Expense::withoutGlobalScope(TenantScope::class)
            ->where('title', 'Super Admin expense')->firstOrFail();
        $this->assertSame($tenant->id, $superAdminExpense->tenant_id);
        $this->get(route('superadmin.records.edit', [
            'module' => 'expenses',
            'record' => $superAdminExpense->id,
            'tenant_id' => $tenant->id,
        ]))->assertOk()->assertSee('Edit expense')->assertSee('Security light');

        $creator = $this->user('president', '9811111211');
        $tableExpense = Expense::create([
            'title' => 'Garden supplies',
            'category' => 'General',
            'bill_no' => 'GARDEN-19',
            'bill_photo' => 'expense-bills/garden.jpg',
            'expense_date' => '2026-10-13',
            'amount' => 300,
            'items_detail' => [['name' => 'Soil', 'quantity' => 1, 'price' => 300, 'total_price' => 300]],
            'created_by' => $creator->id,
        ]);
        $tableExpense->forceFill(['created_at' => '2026-10-14 10:20:00'])->save();
        $this->get(route('superadmin.records.edit', [
            'module' => 'expenses',
            'record' => $tableExpense->id,
            'tenant_id' => 1,
        ]))->assertOk()->assertSee('width="300" height="300"', false);
        $recordsResponse = $this->get(route('superadmin.records', ['module' => 'expenses', 'tenant_id' => 1]))
            ->assertOk()
            ->assertSee('Bill no. / title')
            ->assertSee('GARDEN-19')
            ->assertSee('Garden supplies')
            ->assertSee('13-10-2026')
            ->assertSee('14-10-2026')
            ->assertSee('By: President User')
            ->assertSee('Item Detail')
            ->assertSee('id="expense-items-dialog"', false)
            ->assertSee('id="expense-items-dialog-total"', false)
            ->assertSee('Garden supplies')
            ->assertSee('Soil')
            ->assertSee('width="100" height="100"', false)
            ->assertSee('id="bill-photo-dialog"', false)
            ->assertSee('data-full-image=', false)
            ->assertDontSee('updated_at')
            ->assertDontSee('created_by</th>');
        $this->assertStringNotContainsString('Updated:', $recordsResponse->getContent());

        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.records', 'expenses'))
            ->assertOk()
            ->assertSee('Expenses')
            ->assertSee(route('tenantadmin.records', 'expenses'));
        $this->get(route('tenantadmin.records.create', 'expenses'))
            ->assertOk()
            ->assertSee('Bill Photo')
            ->assertSee('Items Detail')
            ->assertSee('Add more');
        $this->post(route('tenantadmin.records.store', 'expenses'), [
            'title' => 'Tenant Admin expense',
            'expense_date' => '2026-10-14',
            'bill_no' => 'TENANT-42',
            'bill_photo' => UploadedFile::fake()->image('tenant-bill.jpg'),
            'items' => [
                ['name' => 'Garden supplies', 'quantity' => 2, 'price' => 350, 'total_price' => 700],
            ],
        ])->assertRedirect(route('tenantadmin.records', 'expenses'));
        $tenantExpense = Expense::where('title', 'Tenant Admin expense')->firstOrFail();
        $this->assertSame($tenant->id, $tenantExpense->tenant_id);
        $this->get(route('tenantadmin.records.edit', [
            'module' => 'expenses',
            'record' => $tenantExpense->id,
        ]))
            ->assertOk()
            ->assertSee('Edit expense')
            ->assertSee('Garden supplies')
            ->assertSee('width="300" height="300"', false);
    }

    public function test_bill_photo_and_item_totals_are_saved_and_photo_can_be_replaced(): void
    {
        Storage::fake('public');
        $admin = $this->user('admin', '9811111210');

        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'title' => 'Gate repair',
                'description' => 'Replaced entrance motor',
                'bill_no' => 'GATE-45',
                'expense_date' => '2026-10-14',
                'bill_photo' => UploadedFile::fake()->image('bill.jpg'),
                'items' => [
                    ['name' => 'Motor', 'quantity' => 2, 'price' => 1500, 'total_price' => 1],
                    ['name' => 'Labour', 'quantity' => 1.5, 'price' => 400],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $expense = Expense::where('title', 'Gate repair')->firstOrFail();
        $oldPhoto = $expense->bill_photo;
        $this->assertTrue(Storage::disk('public')->exists($oldPhoto));
        $this->assertSame(3600.0, (float) $expense->amount);
        $this->assertEquals([
            ['name' => 'Motor', 'quantity' => 2.0, 'price' => 1500.0, 'total_price' => 3000.0],
            ['name' => 'Labour', 'quantity' => 1.5, 'price' => 400.0, 'total_price' => 600.0],
        ], $expense->items_detail);

        $this->put(route('expenses.update', $expense), [
            'title' => $expense->title,
            'description' => $expense->description,
            'bill_no' => $expense->bill_no,
            'expense_date' => '2026-10-14',
            'bill_photo' => UploadedFile::fake()->image('replacement.jpg'),
            'items' => $expense->items_detail,
        ])->assertRedirect(route('expenses.index'));

        $expense->refresh();
        $this->assertNotSame($oldPhoto, $expense->bill_photo);
        $this->assertFalse(Storage::disk('public')->exists($oldPhoto));
        $this->assertTrue(Storage::disk('public')->exists($expense->bill_photo));
    }

    private function user(string $role, string $mobile): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'mobile' => $mobile,
            'password' => 'password',
            'role' => $role,
            'status' => 'approved',
        ]);
    }

    private function createExpense(User $creator, string $title = 'Lift repair'): Expense
    {
        return Expense::create([
            'title' => $title,
            'category' => 'Repairs',
            'amount' => 1800,
            'expense_date' => '2026-10-12',
            'items_detail' => [
                ['name' => 'Service', 'quantity' => 1, 'price' => 1800, 'total_price' => 1800],
            ],
            'created_by' => $creator->id,
        ]);
    }
}
