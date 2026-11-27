<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    protected $fillable = [
        'user_id', 'opening_cdf', 'opening_usd', 'expected_cdf', 'expected_usd',
        'actual_cdf', 'actual_usd', 'status', 'opened_at', 'closed_at',
        'open_lock',
    ];

    protected function casts(): array { return ['opened_at' => 'datetime', 'closed_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function sales(): HasMany { return $this->hasMany(Sale::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
    public function debtPayments(): HasMany { return $this->hasMany(DebtPayment::class); }
    public function movements(): HasMany { return $this->hasMany(CashMovement::class); }
}
