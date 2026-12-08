<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class CommunityPollVote extends Model
{
    use HasTenant;

    protected $fillable = ['community_post_id', 'user_id', 'option_index'];

    public function post()
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }
}
