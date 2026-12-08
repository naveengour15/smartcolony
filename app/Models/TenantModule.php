<?php

namespace App\Models;

use App\Support\AdminModules;
use Illuminate\Database\Eloquent\Model;

class TenantModule extends Model
{
    protected $table = 'modules';

    protected $fillable = ['tenant_id', 'name', 'status'];

    public static function seedForTenant(int $tenantId): void
    {
        foreach (array_keys(AdminModules::all()) as $name) {
            static::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $name],
                ['status' => 'active']
            );
        }
    }
}
