<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineActionReceipt extends Model
{
    protected $fillable = ['user_id', 'client_action_id', 'request_hash', 'response_status', 'response_location', 'response_body'];
}
