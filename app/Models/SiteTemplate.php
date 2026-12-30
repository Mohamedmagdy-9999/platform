<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteTemplate extends Model
{
    protected $guarded = [];
    protected $casts = ['theme' => 'array', 'pages' => 'array', 'is_active' => 'boolean'];

    public function localName()
    {
        return app()->isLocale('ar') ? $this->name_ar : $this->name_en;
    }
}
