<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class HealthcareContact extends Model
{
    use HasTenant;

    protected $fillable = ['name', 'category', 'phone', 'address'];
}
