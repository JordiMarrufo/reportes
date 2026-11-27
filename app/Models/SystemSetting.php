<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'encrypted'];

    protected function casts(): array
    {
        return ['encrypted' => 'boolean'];
    }

    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : ($this->encrypted ? Crypt::decryptString($value) : $value),
            set: fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($value),
        );
    }
}
