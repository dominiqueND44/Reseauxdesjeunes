<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectIdea extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'message', 'lang', 'ip', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];
}
