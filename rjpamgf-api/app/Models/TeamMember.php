<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Membre du bureau affiché dans l'organigramme */
class TeamMember extends Model
{
    use HasTranslations;

    protected array $translatable = ['role', 'bio'];

    protected $fillable = ['team_group_id', 'name', 'role', 'photo', 'bio', 'email', 'linkedin', 'region_slug', 'is_lead', 'position', 'visible'];

    protected $casts = ['visible' => 'boolean', 'is_lead' => 'boolean'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(TeamGroup::class, 'team_group_id');
    }
}
