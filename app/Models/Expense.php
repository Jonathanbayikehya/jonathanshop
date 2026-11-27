<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = ['cash_register_id', 'user_id', 'label', 'amount', 'currency', 'exchange_rate', 'spent_at', 'cancelled_at'];
    protected function casts(): array { return ['spent_at' => 'datetime', 'cancelled_at' => 'datetime']; }
    public function cashRegister(): BelongsTo { return $this->belongsTo(CashRegister::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
