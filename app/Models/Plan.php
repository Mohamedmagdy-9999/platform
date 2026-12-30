<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];
    protected $casts = ['allow_apk' => 'boolean', 'is_active' => 'boolean', 'price' => 'float'];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function localName()
    {
        return app()->isLocale('ar') ? $this->name_ar : $this->name_en;
    }

    public function localDesc()
    {
        return app()->isLocale('ar') ? $this->desc_ar : $this->desc_en;
    }

    // What an account gets without a paid subscription
    public static function free()
    {
        return static::where('price', 0)->where('is_active', true)->first()
            ?: new static(['name_ar' => '-', 'name_en' => '-', 'price' => 0, 'max_projects' => 0, 'max_pages' => 0, 'allow_apk' => false]);
    }
}
