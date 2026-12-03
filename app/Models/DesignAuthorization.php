<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DesignAuthorization extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'design_authorizations';

    protected $fillable = [
        'design_order_id',
        'version',
        'product_name',
        'product_type',
        'material',
        'color',
        'pantone',
        'pantone_color',
        'dimensions',
        'production_methods',
        'specifications',
        'logistic_details',
        'delivery_time',
        'minimum_volume',
        'printing_tooling_cost',
        'injection_tooling_cost',
        'unit_price',
        'freight_cost',
        'responded_at',
        'is_accepted',
        'rejection_reason',
        'authorizer_name',
        'authorized_at',
        'seller_id',
        'branch_id',
        'contact_id',
    ];

    protected $casts = [
        'production_methods' => 'array',
        'is_accepted' => 'boolean',
        'responded_at' => 'datetime',
        'authorized_at' => 'datetime',
        'minimum_volume' => 'integer',
        'printing_tooling_cost' => 'float',
        'injection_tooling_cost' => 'float',
        'unit_price' => 'float',
        'freight_cost' => 'float',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('signature')->singleFile();
    }

    public function designOrder(): BelongsTo
    {
        return $this->belongsTo(DesignOrder::class, 'design_order_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function isPending(): bool
    {
        return $this->is_accepted === null;
    }
}