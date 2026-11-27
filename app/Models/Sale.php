<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'uuid', 'user_id', 'cash_register_id', 'customer_name', 'customer_phone',
        'total_amount', 'discount', 'paid_amount', 'due_amount', 'currency', 'exchange_rate', 'status', 'sold_at',
    ];

    protected function casts(): array { return ['sold_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function cashRegister(): BelongsTo { return $this->belongsTo(CashRegister::class); }
    public function items(): HasMany { return $this->hasMany(SaleItem::class); }
    public function payments(): HasMany { return $this->hasMany(DebtPayment::class); }
}
