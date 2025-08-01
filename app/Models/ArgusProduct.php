<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArgusProduct extends Model
{
    protected $table = 'argus_products';
    protected $fillable = ['name', 'product_code'];

    public function prices()
    {
        return $this->hasMany(Argus::class, 'product_id');
    }
}
