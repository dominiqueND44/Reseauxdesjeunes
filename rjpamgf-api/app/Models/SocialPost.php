<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class SocialPost extends Model
{
    use HasTranslations;

    protected array $translatable = ['text'];

    protected $fillable = ['network', 'date', 'text', 'tone', 'image', 'url', 'external_id', 'visible'];

    protected $casts = ['date' => 'date', 'visible' => 'boolean'];
}
