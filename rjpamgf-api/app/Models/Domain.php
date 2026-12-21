<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'description'];

    protected $fillable = ['slug', 'icon', 'title', 'description', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean'];
}
