<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleProduct extends Model
{
    protected $table = 'sale_products';

    protected $fillable = [
        'sale_id',
        'product_id',
        'quantity',
        'quantity_to_produce',
        'price',
        'has_low_price',
        'low_price_reason',
        'is_new_design',
        'customization_details',
        'notes',
        'quantity_produced',
        'quantity_shipped',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'quantity_to_produce' => 'integer',
        'quantity_produced' => 'integer',
        'quantity_shipped' => 'integer',
        'price' => 'float',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class, 'sale_product_id');
    }
}
