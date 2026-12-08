<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use App\Models\Concerns\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasTenant, Notifiable;

    protected $fillable = [
        'name', 'mobile', 'email', 'password', 'role', 'house_no', 'block',
        'alt_phone', 'dob', 'members_count', 'address', 'photo_path',
        'status', 'card_no', 'member_since',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'dob' => 'date',
            'member_since' => 'date',
        ];
    }

    // Laravel authenticates via "username" - we use mobile instead of email.
    public function username()
    {
        return 'mobile';
    }

    public function initials(): string
    {
        $parts = explode(' ', trim($this->name));
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $initials .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $initials ?: 'U';
    }

    public function getMemberIdQrPayload(): string
    {
        $colonyName = $this->tenant?->name ?? 'Shingapore Radhakunj';
        $dob = $this->dob ? $this->dob->format('d-m-Y') : 'N/A';
        $memberSince = $this->member_since
            ? $this->member_since->format('d-m-Y')
            : ($this->created_at ? $this->created_at->format('d-m-Y') : 'N/A');
        $houseNo = trim(($this->house_no ?? 'N/A').($this->block ? ' (Block '.$this->block.')' : ''));
        $role = ucfirst($this->role ?? 'Resident');
        $familyCount = $this->members_count ?? 1;

        return implode("\n", [
            "Colony Name: {$colonyName}",
            "Resident Name: {$this->name}",
            "Role: {$role}",
            "Birth Date: {$dob}",
            "House No: {$houseNo}",
            "Member Since: {$memberSince}",
            "Family Member Count: {$familyCount}",
            "Mobile No: {$this->mobile}",
        ]);
    }

    public function getMemberIdQrCode(): string
    {
        $options = new \chillerlan\QRCode\QROptions([
            'outputBase64' => true,
            'scale' => 6,
        ]);

        return (new \chillerlan\QRCode\QRCode($options))->render($this->getMemberIdQrPayload());
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'president']);
    }

    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function effectivePermissions(): array
    {
        $residentPermissions = Role::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->tenant_id)
            ->whereRaw('LOWER(name) = ?', ['resident'])
            ->value('permissions') ?? ['View residents'];
        $assignedPermissions = $this->role_id
            ? Role::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $this->tenant_id)
                ->whereKey($this->role_id)
                ->value('permissions')
            : [];

        return array_values(array_unique(array_merge(
            $residentPermissions,
            $assignedPermissions ?? []
        )));
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->effectivePermissions(), true);
    }

    public function canPermission(string $permission): bool
    {
        return $this->isAdmin() || $this->hasPermission($permission);
    }

    public function canManageExpenses(): bool
    {
        return $this->hasExpenseRole([
            'superadmin',
            'super admin',
            'admin',
            'president',
            'vice president',
            'vice precident',
            'treasurer',
            'koshadhyaksh',
            'koshadhyaksha',
        ]);
    }

    public function canDeleteExpenses(): bool
    {
        return $this->hasExpenseRole(['superadmin', 'super admin', 'admin']);
    }

    private function hasExpenseRole(array $roles): bool
    {
        $roleNames = [$this->role, $this->assignedRole?->name];

        foreach ($roleNames as $roleName) {
            $normalizedRole = preg_replace('/[^a-z0-9]+/', ' ', strtolower($roleName ?? ''));
            if (in_array($normalizedRole, $roles, true)) {
                return true;
            }
        }

        return false;
    }

    public function maintenanceBills()
    {
        return $this->hasMany(MaintenanceBill::class);
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }
}
