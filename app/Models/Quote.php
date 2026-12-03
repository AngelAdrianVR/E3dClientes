<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Quote extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'status',
        'has_low_price',
        'receiver',
        'department',
        'currency',
        'tooling_cost',
        'is_tooling_cost_stroked',
        'freight_option',
        'freight_cost',
        'is_freight_cost_stroked',
        'first_production_days',
        'validity',
        'payment_terms_notice',
        'notes',
        'rejection_reason',
        'customer_responded_at',
        'authorized_by_user_id',
        'authorized_at',
        'is_spanish_template',
        'show_breakdown',
        'created_by_customer',
        'has_early_payment_discount',
        'early_payment_discount_amount',
        'early_paid_at',
        'branch_id',
        'user_id',
        'sale_id',
        'root_quote_id',
        'version',
        'is_active',
    ];

    protected $casts = [
        'authorized_at' => 'datetime',
        'customer_responded_at' => 'datetime',
        'early_paid_at' => 'datetime',
        'has_early_payment_discount' => 'boolean',
        'early_payment_discount_amount' => 'float',
        'is_spanish_template' => 'boolean',
        'show_breakdown' => 'boolean',
        'created_by_customer' => 'boolean',
        'is_active' => 'boolean',
        'is_tooling_cost_stroked' => 'boolean',
        'is_freight_cost_stroked' => 'boolean',
        'has_low_price' => 'boolean',
        'freight_cost' => 'float',
        'version' => 'integer',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('signature')->singleFile();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(QuoteProduct::class);
    }

    public function rootQuote(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'root_quote_id');
    }

    public function getFolioAttribute(): string
    {
        return 'COT-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function isPending(): bool
    {
        return $this->status === config('portal.quote_pending_status');
    }

    public function isAccepted(): bool
    {
        return $this->status === config('portal.quote_accepted_status');
    }

    public function isRejected(): bool
    {
        return $this->status === config('portal.quote_rejected_status');
    }

    public function isAwaitingCustomer(): bool
    {
        return $this->isPending() && $this->authorized_at !== null && $this->is_active;
    }
}