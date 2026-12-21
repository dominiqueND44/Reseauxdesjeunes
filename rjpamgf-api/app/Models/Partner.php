<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = ['name', 'logo', 'url', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean'];
}
