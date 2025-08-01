<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArgusArea extends Model
{
    protected $table = 'argus_areas';
    protected $fillable = ['name', 'area_code'];

    public function prices()
    {
        return $this->hasMany(Argus::class, 'area_id');
    }
}
