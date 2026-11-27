<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportRequest extends Model
{
    protected $fillable = ['user_id', 'report_type_id', 'request_uuid', 'parameters', 'status', 'error_code', 'error_message', 'started_at', 'completed_at'];

    protected function casts(): array
    {
        return ['parameters' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }
}
