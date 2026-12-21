<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasTranslations;

    protected array $translatable = ['description', 'focal_bio'];

    protected $fillable = [
        'slug', 'name', 'focal_point', 'focal_phone', 'focal_email', 'description',
        'focal_photo', 'focal_bio', 'focal_show_contact',
    ];

    protected $casts = ['focal_show_contact' => 'boolean'];

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }
}
