<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['page_block_id', 'user_id', 'data'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
