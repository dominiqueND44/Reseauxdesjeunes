<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Agenda : événement à venir ou passé */
class Event extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'summary', 'body'];

    protected $fillable = [
        'slug', 'title', 'start_date', 'end_date', 'time', 'place', 'region_slug', 'summary', 'body',
        'image', 'tone', 'registration_url', 'status', 'position', 'visible',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'visible' => 'boolean'];

    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('visible', true);
    }
}
