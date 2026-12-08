<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantModule;
use Illuminate\Database\Seeder;

class TenantModuleSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->select('id')->each(
            fn (Tenant $tenant) => TenantModule::seedForTenant((int) $tenant->id)
        );
    }
}
