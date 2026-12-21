<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Action mesurée sur le site public : search, download, outbound, quick_exit, not_found */
class SiteEvent extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = ['search', 'download', 'outbound', 'quick_exit', 'not_found'];

    protected $fillable = ['occurred_on', 'type', 'label', 'value', 'path', 'lang', 'visitor_hash'];

    protected function casts(): array
    {
        return ['occurred_on' => 'date', 'value' => 'integer'];
    }
}
