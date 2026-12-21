<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'eyebrow', 'subtitle', 'seo_title', 'seo_description'];

    protected $fillable = [
        'slug', 'path', 'title', 'eyebrow', 'subtitle', 'banner',
        'seo_title', 'seo_description', 'og_image', 'system', 'visible',
    ];

    protected $casts = ['system' => 'boolean', 'visible' => 'boolean'];

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class)->orderBy('position');
    }

    /** Rubrique du site (premier segment de l'adresse), pour l'image de bandeau par défaut */
    public function section(): string
    {
        $first = explode('/', (string) $this->path)[0];

        return $first === '' ? 'default' : $first;
    }

    /** Identifiant de bloc libre sur cette page (ex. « q6 ») */
    public function nextBlockUid(): string
    {
        $prefix = substr($this->slug, 0, 1) ?: 'b';
        $used = $this->blocks()->pluck('uid')->all();
        $n = 1;
        while (in_array($prefix.$n, $used, true)) {
            $n++;
        }

        return $prefix.$n;
    }
}
