<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebtPayment extends Model
{
    protected $fillable = ['sale_id', 'cash_register_id', 'user_id', 'amount_paid', 'applied_amount', 'currency', 'exchange_rate', 'paid_at', 'voided_at', 'voided_by'];
    protected function casts(): array { return ['paid_at' => 'datetime', 'voided_at' => 'datetime']; }
    public function sale(): BelongsTo { return $this->belongsTo(Sale::class); }
}
