<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Tenant extends Authenticatable
{
    use Notifiable;

    protected static function booted(): void
    {
        static::created(fn (Tenant $tenant) => TenantModule::seedForTenant((int) $tenant->id));
    }

    protected $fillable = [
        'name', 'slug', 'domain', 'email', 'password', 'state', 'city',
        'pincode', 'address', 'contact', 'colony_image', 'logo',
        'registration_no', 'latitude', 'longitude', 'is_active',
        'default_maintenance_amount', 'next_maintenance_amount', 'next_maintenance_effective_month',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function residentRole(): HasOne
    {
        return $this->hasOne(Role::class)->whereRaw('LOWER(name) = ?', ['resident']);
    }

    public function bankDetails(): HasMany
    {
        return $this->hasMany(BankDetail::class);
    }
}
