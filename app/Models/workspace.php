<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workspace extends Model
{
    protected $fillable = [
        'title',
        'description',
        'user_id',
        'is_default',
    ];

    public function user()
    {
        return $this->belongsTo(User::class); // Relación inversa
    }

    public function widgets()
    {
        return $this->hasMany(Widgets::class);
    }
}
