<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Production extends Model
{
    use HasFactory;

    protected $table = 'productions';

    protected $fillable = [
        'sale_product_id',
        'created_by_user_id',
        'quantity_to_produce',
        'estimated_finish_at',
        'estimated_finish_note',
        'status',
        'started_at',
        'finished_at',
        'good_units',
        'scrap',
        'scrap_reason',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'estimated_finish_at' => 'date',
        'quantity_to_produce' => 'integer',
        'good_units' => 'integer',
        'scrap' => 'integer',
    ];

    public function saleProduct(): BelongsTo
    {
        return $this->belongsTo(SaleProduct::class, 'sale_product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }
}