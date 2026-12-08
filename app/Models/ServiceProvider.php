<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class ServiceProvider extends Model
{
    use HasTenant;

    protected $fillable = ['name', 'category', 'phone', 'rating', 'verified', 'added_by'];

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
