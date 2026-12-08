<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class EventOrganiser extends Model
{
    use HasTenant;

    protected $fillable = ['event_id', 'name', 'mobile'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
