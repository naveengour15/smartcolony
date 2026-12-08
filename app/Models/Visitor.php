<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use HasTenant;

    protected $fillable = [
        'resident_id', 'visitor_name', 'phone', 'purpose', 'vehicle_no',
        'entry_time', 'exit_time', 'status',
    ];

    protected function casts(): array
    {
        return [
            'entry_time' => 'datetime',
            'exit_time' => 'datetime',
        ];
    }

    public function resident()
    {
        return $this->belongsTo(User::class, 'resident_id');
    }
}
