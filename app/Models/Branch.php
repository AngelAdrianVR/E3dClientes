<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Branch extends Authenticatable implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'branches';

    protected $fillable = [
        'client_number',
        'name',
        'group_name',
        'business_name',
        'bank_account',
        'password',
        'rfc',
        'address',
        'post_code',
        'status',
        'parent_branch_id',
        'account_manager_id',
        'meet_way',
        'payment_method',
        'payment_submethod',
        'cfdi_use',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('signature');
    }

    public function contactable(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    public function contacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    public function primaryContact()
    {
        return $this->morphOne(Contact::class, 'contactable')->where('is_primary', true);
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'branch_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'branch_id');
    }

    public function designAuthorizations(): HasMany
    {
        return $this->hasMany(DesignAuthorization::class, 'branch_id');
    }

    public function designOrders(): HasMany
    {
        return $this->hasMany(DesignOrder::class, 'branch_id');
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(BranchPrice::class, 'branch_id');
    }

    public function suggestedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'branch_suggested_products', 'branch_id', 'product_id');
    }

    public function displayName(): string
    {
        return $this->business_name ?: $this->name;
    }
}
