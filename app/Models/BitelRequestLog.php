<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BitelRequestLog extends Model
{
    protected $fillable = ['request_id', 'destination_id', 'method', 'status_code', 'duration_ms', 'error_code'];
}
