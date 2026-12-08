<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class ParkingSlot extends Model
{
    use HasTenant;

    protected $fillable = ['slot_no', 'house_no', 'vehicle_no', 'type', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
