<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['shop_name', 'default_usd_to_cdf_rate', 'low_stock_threshold'];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'shop_name' => 'Jonathan Shop',
            'default_usd_to_cdf_rate' => 2350,
            'low_stock_threshold' => 3,
        ]);
    }
}
