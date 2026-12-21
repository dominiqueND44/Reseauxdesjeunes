<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Lang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class News extends Model
{
    use HasTranslations;

    protected $table = 'news';

    protected array $translatable = ['title', 'excerpt', 'body'];

    protected $fillable = [
        'slug', 'title', 'excerpt', 'body', 'date', 'category', 'region_id', 'project_id',
        'tone', 'image', 'status', 'author_id',
    ];

    protected $casts = ['date' => 'date'];

    /** Publiées et dont la date est atteinte (publication programmée) */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereDate('date', '<=', now());
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function categoryLabel(?string $lang = null): ?string
    {
        return Lang::pick(config('rjpamgf.news_categories.'.$this->category), $lang);
    }
}
