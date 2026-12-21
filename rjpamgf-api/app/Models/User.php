<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'region_slug', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Publie sans validation : administrateur et responsable communication */
    public function canPublish(): bool
    {
        return $this->hasRole('admin', 'communication');
    }

    /** Peut modifier les textes français (le traducteur ne touche qu'à l'anglais) */
    public function canEditFrench(): bool
    {
        return ! $this->hasRole('traducteur');
    }

    public function roleLabel(): string
    {
        return config('rjpamgf.roles.'.$this->role, $this->role);
    }
}
