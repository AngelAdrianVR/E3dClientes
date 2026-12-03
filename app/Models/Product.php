<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'description',
        'product_type',
        'is_used_as_component',
        'code',
        'base_price',
        'is_sellable',
        'is_purchasable',
        'requires_director_approval',
        'material',
        'large',
        'height',
        'width',
        'diameter',
        'measure_unit',
        'currency',
        'caracteristics',
        'cost',
        'min_quantity',
        'max_quantity',
        'brand_id',
        'product_family_id',
        'parent_id',
    ];

    protected $casts = [
        'is_sellable' => 'boolean',
        'is_purchasable' => 'boolean',
        'archived_at' => 'datetime',
        'large' => 'float',
        'height' => 'float',
        'width' => 'float',
        'diameter' => 'float',
        'base_price' => 'float',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('default');
        $this->addMediaCollection('images');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(BranchPrice::class, 'product_id');
    }

    public function quoteProducts(): HasMany
    {
        return $this->hasMany(QuoteProduct::class);
    }

    public function getCurrencyAttribute($value): string
    {
        return $value ?: 'MXN';
    }
}
