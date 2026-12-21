<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** Revue de presse : article paru dans un média */
class PressArticle extends Model
{
    use HasTranslations;

    protected array $translatable = ['title'];

    protected $fillable = ['title', 'media', 'date', 'url', 'position', 'visible'];

    protected $casts = ['date' => 'date', 'visible' => 'boolean'];
}
