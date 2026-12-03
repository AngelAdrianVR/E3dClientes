<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class QuoteProduct extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'quote_products';

    protected $fillable = [
        'quote_id',
        'product_id',
        'custom_name',
        'custom_cost',
        'custom_measure_unit',
        'quantity',
        'unit_price',
        'has_low_price',
        'low_price_reason',
        'notes',
        'show_image',
        'customization_details',
        'customer_approval_status',
        'is_restock',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'custom_cost' => 'float',
        'show_image' => 'boolean',
        'has_low_price' => 'boolean',
        'is_restock' => 'boolean',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('custom_product_images');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function displayName(): string
    {
        return $this->custom_name ?: ($this->product?->name ?? 'Producto');
    }

    public function measureUnit(): ?string
    {
        return $this->custom_measure_unit ?: $this->product?->measure_unit;
    }
}
