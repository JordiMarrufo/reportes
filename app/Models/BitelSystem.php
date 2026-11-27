<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BitelSystem extends Model
{
    protected $fillable = ['code', 'name', 'base_url', 'auth_path', 'auth_method', 'timeout_seconds', 'active'];
}
