<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    protected $fillable = [
        'cash_register_id', 'user_id', 'type', 'direction', 'label', 'amount', 'currency',
        'exchange_rate', 'source_type', 'source_id', 'voided_at', 'voided_by',
    ];

    public function cashRegister(): BelongsTo { return $this->belongsTo(CashRegister::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function getCdfEquivalentAttribute(): float
    {
        return (float) $this->amount * ($this->currency === 'USD' ? (float) $this->exchange_rate : 1);
    }
}
