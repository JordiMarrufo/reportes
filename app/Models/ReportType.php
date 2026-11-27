<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportType extends Model
{
    protected $fillable = ['code', 'name', 'description', 'bitel_system_id', 'parameters', 'permissions', 'output_format', 'timeout_seconds', 'active'];

    protected function casts(): array
    {
        return ['parameters' => 'array', 'permissions' => 'array', 'active' => 'boolean'];
    }
}
