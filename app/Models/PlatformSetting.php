<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $guarded = [];

    public static function value($key, $default = null)
    {
        return optional(static::where('key', $key)->first())->getAttribute('value') ?: $default;
    }
}
