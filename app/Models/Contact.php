<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'contactable_id',
        'contactable_type',
        'name',
        'prefix',
        'charge',
        'area',
        'birthdate',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'birthdate' => 'date',
    ];

    //relationships

    public function contactable(): MorphTo
    {
        return $this->morphTo();
    }

    public function details(): HasMany
    {
        return $this->hasMany(ContactDetail::class);
    }

    public function getEmailAttribute(): ?string
    {
        return $this->details->firstWhere('type', 'Correo')?->value;
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->details->firstWhere('type', 'Teléfono')?->value
            ?? $this->details->firstWhere('type', 'Whatsapp')?->value;
    }

    public function getDisplayNameAttribute(): string
    {
        return trim(($this->prefix ? $this->prefix . ' ' : '') . $this->name);
    }
}
