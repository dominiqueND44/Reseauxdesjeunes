<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Page vue sur le site public (statistiques sans cookie, voir App\Support\Visitor) */
class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'view_id', 'visited_on', 'path', 'lang', 'source', 'referrer_host', 'device', 'browser', 'os',
        'visitor_hash', 'is_landing', 'ttfb_ms', 'fcp_ms', 'lcp_ms', 'cls', 'inp_ms', 'duration_ms',
    ];

    protected function casts(): array
    {
        return ['visited_on' => 'date', 'is_landing' => 'boolean', 'cls' => 'float'];
    }
}
