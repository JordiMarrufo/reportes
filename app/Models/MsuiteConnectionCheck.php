<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsuiteConnectionCheck extends Model
{
    protected $fillable = ['component', 'status', 'http_status', 'bridge_http_status', 'duration_ms', 'attempts', 'error_code', 'error_description', 'recommendation', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
