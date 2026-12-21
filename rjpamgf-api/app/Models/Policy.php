<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Policy extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'summary', 'body'];

    protected $fillable = ['slug', 'icon', 'title', 'summary', 'body', 'file', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean'];
}
