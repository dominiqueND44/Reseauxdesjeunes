<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** Album photos ; photos = liste ordonnée [{ image, caption: { fr, en } }] */
class Album extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'description'];

    protected $fillable = ['slug', 'title', 'date', 'description', 'cover', 'photos', 'position', 'visible'];

    protected $casts = ['date' => 'date', 'photos' => 'array', 'visible' => 'boolean'];

    /** Photos qui ont bien une image */
    public function photoList(): array
    {
        return array_values(array_filter((array) $this->photos, fn ($p) => is_array($p) && ! empty($p['image'])));
    }
}
