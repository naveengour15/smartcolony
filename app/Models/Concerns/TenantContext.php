<?php

namespace App\Models\Concerns;

class TenantContext
{
    private static ?int $tenantId = null;

    public static function id(): int
    {
        return self::$tenantId ?? (int) config('tenancy.default_id', 1);
    }

    public static function set(?int $tenantId): void
    {
        self::$tenantId = $tenantId;
    }
}
