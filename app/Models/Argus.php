<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Argus extends Model
{
    protected $table = 'arguses';
    protected $fillable = ['area_id', 'product_id', 'value', 'code', 'period'];

    public function area()
    {
        return $this->belongsTo(ArgusArea::class, 'area_id');
    }

    public function product()
    {
        return $this->belongsTo(ArgusProduct::class, 'product_id');
    }
}
