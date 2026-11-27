<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationAudit extends Model
{
    protected $fillable = [
        'user_id', 'operation_type', 'operation_id', 'action', 'summary', 'reason',
        'before_values', 'after_values',
    ];

    protected function casts(): array
    {
        return ['before_values' => 'array', 'after_values' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
