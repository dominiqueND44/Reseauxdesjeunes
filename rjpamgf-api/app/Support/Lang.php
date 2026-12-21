<?php

namespace App\Support;

/**
 * Gestion du bilingue FR / EN.
 * Un champ traduisible est stocké sous la forme ['fr' => '...', 'en' => '...'].
 * L'API renvoie une simple chaîne dans la langue demandée, avec repli sur le français.
 */
class Lang
{
    public const DEFAULT = 'fr';

    public const SUPPORTED = ['fr', 'en'];

    public static function current(): string
    {
        $lang = app()->getLocale();

        return in_array($lang, self::SUPPORTED, true) ? $lang : self::DEFAULT;
    }

    public static function isTranslation(mixed $value): bool
    {
        if (! is_array($value) || $value === []) {
            return false;
        }

        foreach (array_keys($value) as $key) {
            if (! in_array($key, self::SUPPORTED, true)) {
                return false;
            }
        }

        return true;
    }

    /** Valeur d'un champ traduisible dans la langue voulue */
    public static function pick(mixed $value, ?string $lang = null): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! is_array($value)) {
            return (string) $value;
        }
        $lang ??= self::current();
        $text = trim((string) ($value[$lang] ?? ''));
        if ($text === '') {
            $text = trim((string) ($value[self::DEFAULT] ?? ''));
        }

        return $text === '' ? null : $text;
    }

    /**
     * Parcourt une structure (données d'un bloc) :
     * - remplace chaque champ { fr, en } par le texte de la langue voulue ;
     * - transforme les chemins d'images en URL absolues.
     */
    public static function localize(mixed $value, ?string $lang = null, ?string $key = null): mixed
    {
        if (self::isTranslation($value)) {
            return self::pick($value, $lang) ?? '';
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = self::localize($v, $lang, is_string($k) ? $k : null);
            }

            return $out;
        }
        if ($key !== null && in_array($key, Media::IMAGE_KEYS, true)) {
            return Media::url($value);
        }

        return $value;
    }
}
