<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'summary', 'description', 'target', 'results'];

    protected $fillable = [
        'slug', 'title', 'donor', 'zone', 'status', 'summary', 'description', 'target', 'results',
        'start_date', 'end_date', 'tone', 'image', 'featured', 'position', 'visible',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'visible' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }
}
