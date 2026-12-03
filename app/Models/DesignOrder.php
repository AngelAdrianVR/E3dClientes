<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DesignOrder extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'design_orders';

    protected $fillable = [
        'order_title',
        'specifications',
        'status',
        'is_hight_priority',
        'requester_id',
        'designer_id',
        'design_category_id',
        'design_id',
        'modifies_design_id',
        'branch_id',
        'contact_id',
        'authorized_user_name',
        'authorized_at',
        'reuse_justification',
        'assigned_at',
        'started_at',
        'finished_at',
        'due_date',
    ];

    protected $casts = [
        'is_hight_priority' => 'boolean',
        'authorized_at' => 'datetime',
        'assigned_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'due_date' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('results');
        $this->addMediaCollection('plano');
        $this->addMediaCollection('logo');
        $this->addMediaCollection('design_order_files');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DesignCategory::class, 'design_category_id');
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function authorizations(): HasMany
    {
        return $this->hasMany(DesignAuthorization::class, 'design_order_id');
    }
}
