<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class OrderPaymentCorrection extends Model
{
    use BranchScoped;

    public const UPDATED_AT = null;

    protected $fillable = [
        'branch_id', 'order_id', 'order_payment_id', 'version', 'action',
        'old_amount', 'new_amount', 'reason', 'corrected_by', 'corrected_by_name',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'old_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Payment correction history cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Payment correction history cannot be deleted.'));
    }
}
