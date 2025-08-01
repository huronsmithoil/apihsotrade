<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Widgets extends Model
{
    protected $fillable = [
        'workspace_id',
        'type',
        'position_row',
        'position_col',
        'query',
        'size_cols',
        'size_rows',
    ];

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }
}
