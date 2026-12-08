<?php

namespace App\Models;

use App\Support\AdminModules;
use Illuminate\Database\Eloquent\Model;

class TenantModule extends Model
{
    protected $table = 'modules';

    protected $fillable = ['tenant_id', 'name', 'status'];

    private static array $tenantStatusCache = [];

    protected static function booted(): void
    {
        static::saved(fn (TenantModule $module) => static::clearTenantCache((int) $module->tenant_id));
        static::deleted(fn (TenantModule $module) => static::clearTenantCache((int) $module->tenant_id));
    }

    public static function clearTenantCache(?int $tenantId = null): void
    {
        if ($tenantId === null) {
            static::$tenantStatusCache = [];
            return;
        }

        unset(static::$tenantStatusCache[$tenantId]);
    }

    public static function isEnabledForTenant(?int $tenantId, string $moduleName): bool
    {
        if (! $tenantId) {
            return true;
        }

        if (! array_key_exists($tenantId, static::$tenantStatusCache)) {
            static::$tenantStatusCache[$tenantId] = static::query()
                ->where('tenant_id', $tenantId)
                ->pluck('status', 'name')
                ->all();
        }

        if (! array_key_exists($moduleName, static::$tenantStatusCache[$tenantId])) {
            return true;
        }

        return static::$tenantStatusCache[$tenantId][$moduleName] === 'active';
    }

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
