<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerWearer extends Model
{
    protected $fillable = ['name', 'relationship', 'is_personal', 'archived_at'];

    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function measurementRevisions(): HasMany
    {
        return $this->hasMany(MeasurementProfile::class);
    }
}
