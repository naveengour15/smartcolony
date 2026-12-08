<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class JobPost extends Model
{
    use HasTenant;

    protected $fillable = ['posted_by', 'title', 'description', 'type', 'contact', 'status', 'closed_at', 'closed_by'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function canBeClosedBy(User $user): bool
    {
        if ((int) $this->posted_by === (int) $user->id || $user->isAdmin()) {
            return true;
        }

        return strtolower(trim($user->assignedRole?->name ?? '')) === 'president';
    }
}
