<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasTenant;

    protected $fillable = [
        'title', 'description', 'location', 'event_date', 'amount_type',
        'amount', 'qr_path', 'banner_path', 'created_by',
    ];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function organisers()
    {
        return $this->hasMany(EventOrganiser::class);
    }

    public function payments()
    {
        return $this->hasMany(EventPayment::class);
    }

    public function rsvps()
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function totalCollected(): float
    {
        return (float) $this->payments()->where('status', 'approved')->sum('amount');
    }
}
