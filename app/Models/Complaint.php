<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    use HasTenant;

    protected $fillable = ['user_id', 'category', 'title', 'description', 'image_path', 'status', 'assigned_to'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(ComplaintMessage::class)->with('user')->oldest();
    }
}
