<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** Document à télécharger (rapport, guide...) */
class Document extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'summary'];

    protected $fillable = ['slug', 'title', 'type', 'date', 'summary', 'file', 'cover', 'position', 'visible'];

    protected $casts = ['date' => 'date', 'visible' => 'boolean'];
}
