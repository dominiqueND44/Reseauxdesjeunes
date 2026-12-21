<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Inscription « S'engager » : partenaire, membre ou bénévole */
class Membership extends Model
{
    protected $fillable = [
        'type', 'name', 'email', 'phone', 'region_slug', 'age', 'association', 'organization', 'organization_type', 'website', 'motivation',
        'consent', 'lang', 'ip', 'handled_at',
    ];

    protected $casts = ['consent' => 'boolean', 'age' => 'integer', 'handled_at' => 'datetime'];

    public function typeLabel(): string
    {
        return config('rjpamgf.membership_types.'.$this->type, 'Membre');
    }

    public function isPartner(): bool
    {
        return $this->type === 'partenaire';
    }

    public function organizationTypeLabel(): ?string
    {
        return $this->organization_type ? config('rjpamgf.partner_types.'.$this->organization_type, $this->organization_type) : null;
    }
}
