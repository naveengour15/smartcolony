<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class CommunityPost extends Model
{
    use HasTenant;

    protected $fillable = ['user_id', 'content', 'image_path', 'likes_count', 'poll_question', 'poll_options'];

    protected function casts(): array
    {
        return ['poll_options' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(CommunityComment::class)->with('user')->oldest();
    }

    public function pollVotes()
    {
        return $this->hasMany(CommunityPollVote::class);
    }
}
