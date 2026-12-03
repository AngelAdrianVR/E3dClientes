<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchPrice extends Model
{
    protected $table = 'branch_price_history';

    protected $fillable = [
        'branch_id',
        'product_id',
        'user_id',
        'currency',
        'price',
        'valid_from',
        'valid_to',
    ];

    protected $casts = [
        'price' => 'float',
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
