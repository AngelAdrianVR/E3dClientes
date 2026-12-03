<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Sale extends Model
{
    use HasFactory;

    protected $table = 'sales';

    protected $fillable = [
        'branch_id',
        'quote_id',
        'contact_id',
        'user_id',
        'invoice_id',
        'currency',
        'type',
        'status',
        'has_low_price',
        'pre_invoice_folio',
        'stamped_invoice_folio',
        'billing_status',
        'pre_invoice_status',
        'order_via',
        'shipping_option',
        'promise_date',
        'notes',
        'is_high_priority',
        'total_amount',
        'freight_option',
        'freight_cost',
        'tooling_cost',
        'authorized_user_name',
        'authorized_at',
    ];

    protected $casts = [
        'authorized_at' => 'datetime',
        'promise_date' => 'date',
        'is_high_priority' => 'boolean',
        'total_amount' => 'float',
        'freight_cost' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function saleProducts(): HasMany
    {
        return $this->hasMany(SaleProduct::class);
    }

    public function productions(): HasManyThrough
    {
        return $this->hasManyThrough(
            Production::class,
            SaleProduct::class,
            'sale_id',
            'sale_product_id',
            'id',
            'id'
        );
    }
}