<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormMessage extends Model
{
    protected $guarded = [];
    protected $casts = ['data' => 'array'];
}
