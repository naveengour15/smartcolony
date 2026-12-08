<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class ComplaintMessage extends Model
{
    use HasTenant;

    protected $fillable = ['complaint_id', 'user_id', 'author_name', 'body'];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
