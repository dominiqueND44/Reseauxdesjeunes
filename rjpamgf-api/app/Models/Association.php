<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** Association membre du Réseau */
class Association extends Model
{
    use HasTranslations;

    protected array $translatable = ['description'];

    protected $fillable = ['slug', 'name', 'logo', 'region_slug', 'description', 'url', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean'];
}
