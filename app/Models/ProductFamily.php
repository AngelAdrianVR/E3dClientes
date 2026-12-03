<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductFamily extends Model
{
    protected $table = 'product_families';

    protected $fillable = [
        'name',
        'key',
        'sat_code',
    ];
}
