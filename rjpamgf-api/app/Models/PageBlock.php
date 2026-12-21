<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageBlock extends Model
{
    protected $fillable = ['page_id', 'uid', 'type', 'position', 'visible', 'data'];

    protected $casts = ['data' => 'array', 'visible' => 'boolean'];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(BlockRevision::class)->latest('id');
    }

    public function typeLabel(): string
    {
        return config('rjpamgf.block_types.'.$this->type, $this->type);
    }
}
