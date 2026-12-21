<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'description'];

    protected $fillable = ['title', 'url', 'file', 'poster', 'date', 'description', 'position', 'visible'];

    protected $casts = ['date' => 'date', 'visible' => 'boolean'];
}
