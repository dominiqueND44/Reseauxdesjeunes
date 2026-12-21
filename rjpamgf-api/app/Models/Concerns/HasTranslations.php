<?php

namespace App\Models\Concerns;

use App\Support\Lang;

/**
 * Modèles avec des colonnes JSON { fr, en }.
 * Le modèle déclare : protected array $translatable = ['title', ...];
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable ?? [], 'array'));
    }

    /** Texte dans la langue courante (repli FR), ou null */
    public function tr(string $attribute, ?string $lang = null): ?string
    {
        return Lang::pick($this->getAttribute($attribute), $lang);
    }

    public function isTranslatable(string $attribute): bool
    {
        return in_array($attribute, $this->translatable ?? [], true);
    }
}
