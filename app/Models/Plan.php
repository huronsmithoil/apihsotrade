<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'starts_at',
        'ends_at',
        'region'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
