<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasTenant;

    public const PERMISSIONS = [
        'View residents',
        'Manage residents',
        'Manage bills',
        'Manage complaints',
        'Post notices',
        'Manage events',
        'View reports',
        'Manage roles',
    ];

    protected $fillable = ['name', 'color', 'permissions'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
