<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmartUtility extends Model
{
    use HasTenant;

    protected $fillable = [
        'label',
        'status',
        'is_active',
        'sort_order',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function seedDefaultsForTenant(?int $tenantId): void
    {
        if (! $tenantId || static::query()->exists()) {
            return;
        }

        $defaults = [
            ['label' => 'Water Supply', 'status' => 'Normal — next refill 6 AM tomorrow', 'is_active' => true, 'sort_order' => 1],
            ['label' => 'Power Backup', 'status' => 'Generator fuel at 82%', 'is_active' => true, 'sort_order' => 2],
            ['label' => 'Street Lighting', 'status' => 'All zones operational', 'is_active' => true, 'sort_order' => 3],
            ['label' => 'Waste Collection', 'status' => 'Scheduled — 7:30 AM daily', 'is_active' => true, 'sort_order' => 4],
            ['label' => 'CCTV Network', 'status' => '48 / 48 cameras online', 'is_active' => true, 'sort_order' => 5],
            ['label' => 'Gate Access', 'status' => 'Biometric + QR active', 'is_active' => true, 'sort_order' => 6],
        ];

        foreach ($defaults as $row) {
            static::query()->create($row);
        }
    }
}
