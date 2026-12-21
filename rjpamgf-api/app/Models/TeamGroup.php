<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Niveau de l'organigramme (Présidence, Bureau exécutif...), rattaché ou non à un niveau parent */
class TeamGroup extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'description'];

    protected $fillable = ['parent_id', 'slug', 'title', 'description', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(TeamGroup::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(TeamGroup::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class)->orderBy('position')->orderBy('id');
    }
}
