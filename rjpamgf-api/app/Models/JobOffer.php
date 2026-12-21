<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Offre (emploi, stage, bénévolat, consultance) ; table jobs_offers car « jobs » sert à la file d'attente */
class JobOffer extends Model
{
    use HasTranslations;

    protected $table = 'jobs_offers';

    protected array $translatable = ['title', 'summary', 'body'];

    protected $fillable = [
        'slug', 'title', 'type', 'location', 'deadline', 'summary', 'body', 'file',
        'apply_email', 'apply_url', 'position', 'visible',
    ];

    protected $casts = ['deadline' => 'date', 'visible' => 'boolean'];

    /** Visibles et dont la date limite n'est pas dépassée (ou sans date) */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('visible', true)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString()));
    }
}
