<?php

use App\Models\Tenant;
use App\Models\TenantModule;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Tenant::query()->pluck('id') as $tenantId) {
            TenantModule::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => 'smart-city'],
                ['status' => 'active']
            );
        }
    }

    public function down(): void
    {
        TenantModule::query()->where('name', 'smart-city')->delete();
    }
};
