<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use HasTenant;

    protected $fillable = ['title', 'body', 'tag', 'posted_by'];

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
