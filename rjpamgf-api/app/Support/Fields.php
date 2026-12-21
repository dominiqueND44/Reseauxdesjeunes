<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Region;
use App\Models\TeamGroup;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Traitement des formulaires de l'administration à partir d'une liste de champs
 * (config/blocks.php et config/admin_resources.php).
 * Un même moteur sert aux blocs de page et aux contenus (actualités, projets...).
 */
class Fields
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private Request $request, private User $user) {}

    /** Convertit un chemin « data.items.0.title » en nom HTML « data[items][0][title] » */
    public static function htmlName(string $dot): string
    {
        $parts = explode('.', $dot);
        $first = array_shift($parts);

        return $first.implode('', array_map(fn ($p) => "[$p]", $parts));
    }

    public static function join(string $path, string $name): string
    {
        return $path === '' ? $name : $path.'.'.$name;
    }

    /** Options des listes déroulantes */
    public static function options(array $field): array
    {
        if (isset($field['options']) && is_array($field['options'])) {
            return $field['options'];
        }
        if (isset($field['options']) && is_string($field['options'])) {
            return collect(config($field['options'], []))
                ->map(fn ($label) => is_array($label) ? ($label['fr'] ?? reset($label)) : $label)
                ->all();
        }
        if ($field['type'] === 'icon') {
            return config('rjpamgf.icons');
        }

        return match ($field['source'] ?? null) {
            'regions' => Region::orderBy('name')->pluck('name', 'id')->all(),
            'projects' => Project::orderBy('position')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('title', 'fr')])->all(),
            'team_groups' => self::teamGroupOptions(),
            default => [],
        };
    }

    /** Niveaux de l'organigramme en arbre : « Présidence », « — Bureau exécutif », « — — Commission »... */
    private static function teamGroupOptions(): array
    {
        $groups = TeamGroup::orderBy('position')->orderBy('id')->get();
        $byParent = $groups->groupBy(fn ($g) => $groups->contains('id', $g->parent_id) ? $g->parent_id : 0);
        $out = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$out, $byParent) {
            foreach ($byParent->get($parentId, []) as $g) {
                if (isset($out[$g->id])) {
                    continue;
                }
                $out[$g->id] = str_repeat('— ', $depth).$g->tr('title', 'fr');
                $walk($g->id, $depth + 1);
            }
        };
        $walk(0, 0);
        foreach ($groups as $g) {
            $out[$g->id] ??= $g->tr('title', 'fr');
        }

        return $out;
    }

    /** Valeurs vides d'un formulaire (nouveau bloc) : même forme que ce que l'API renvoie */
    public static function blank(array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            $out[$field['name']] = match ($field['type']) {
                'trans', 'trans_area' => ['fr' => '', 'en' => ''],
                'checkbox' => (bool) ($field['default'] ?? false),
                'repeater', 'belongs_to_many' => [],
                'group' => empty($field['optional']) ? self::blank($field['fields']) : null,
                default => $field['default'] ?? null,
            };
        }

        return $out;
    }

    /**
     * Valide et construit les valeurs à enregistrer.
     *
     * @throws ValidationException
     */
    public function process(array $fields, array $input, array $old, string $path, string $folder): array
    {
        $this->errors = [];
        $out = $this->walk($fields, $input, $old, $path, $folder);

        if ($this->errors) {
            throw ValidationException::withMessages($this->errors);
        }

        return $out;
    }

    private function walk(array $fields, array $input, array $old, string $path, string $folder): array
    {
        $out = [];
        foreach ($fields as $field) {
            $name = $field['name'];
            if (! empty($field['readonly'])) {
                continue;
            }
            $dot = self::join($path, $name);
            $out[$name] = $this->value($field, $input, $old, $dot, $folder);
        }

        return $out;
    }

    private function fail(string $dot, string $message): void
    {
        $this->errors[$dot] = $message;
    }

    private function value(array $field, array $input, array $old, string $dot, string $folder): mixed
    {
        $name = $field['name'];
        $in = $input[$name] ?? null;
        $prev = $old[$name] ?? null;
        $required = ! empty($field['required']);

        switch ($field['type']) {
            case 'trans':
            case 'trans_area':
                $fr = $this->user->canEditFrench()
                    ? trim((string) ($in['fr'] ?? ''))
                    : (string) ($prev['fr'] ?? '');
                $en = trim((string) ($in['en'] ?? ''));
                if ($required && $fr === '') {
                    $this->fail("$dot.fr", 'Le texte en français est obligatoire.');
                }

                return ['fr' => $fr, 'en' => $en];

            case 'text':
            case 'textarea':
            case 'email':
            case 'url':
            case 'slug':
                $value = trim((string) $in);
                if ($value === '') {
                    if ($required) {
                        $this->fail($dot, 'Ce champ est obligatoire.');
                    }

                    return null;
                }
                if ($field['type'] === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->fail($dot, 'Adresse e-mail invalide.');
                }
                if ($field['type'] === 'url' && ! filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->fail($dot, 'Adresse web invalide (elle doit commencer par https://).');
                } elseif ($field['type'] === 'url' && ! empty($field['video']) && ! VideoLink::isSupported($value)) {
                    $this->fail($dot, 'Indiquez le lien d\'une vidéo YouTube ou Vimeo.');
                }
                if ($field['type'] === 'slug') {
                    $value = Str::slug($value);
                }

                return mb_substr($value, 0, $field['max'] ?? 5000);

            case 'path':
                // Lien interne : sans langue, sans slash initial
                $value = trim((string) $in);
                $value = preg_replace('#^https?://[^/]+#', '', $value);
                $value = trim($value, '/ ');
                $value = preg_replace('#^(fr|en)(/|$)#', '', $value);

                return $value;

            case 'number':
                if ($in === null || $in === '') {
                    if ($required && ! isset($field['default'])) {
                        $this->fail($dot, 'Ce champ est obligatoire.');
                    }

                    return $field['default'] ?? null;
                }
                if (! is_numeric($in)) {
                    $this->fail($dot, 'Indiquez un nombre entier.');

                    return null;
                }
                if (isset($field['min'], $field['max']) && ((int) $in < $field['min'] || (int) $in > $field['max'])) {
                    $this->fail($dot, "Indiquez un nombre entre {$field['min']} et {$field['max']}.");
                }

                return (int) $in;

            case 'checkbox':
                return (bool) $in;

            case 'date':
                $value = trim((string) $in);
                if ($value === '') {
                    if ($required) {
                        $this->fail($dot, 'La date est obligatoire.');
                    }

                    return null;
                }
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    $this->fail($dot, 'Date invalide.');
                }

                return $value;

            case 'select':
            case 'icon':
            case 'belongs_to':
                $options = self::options($field);
                if ($in === null || $in === '') {
                    if ($required) {
                        $this->fail($dot, 'Choisissez une valeur.');
                    }

                    return null;
                }
                if (! array_key_exists($in, $options)) {
                    $this->fail($dot, 'Valeur non autorisée.');

                    return null;
                }

                return $field['type'] === 'belongs_to' ? (int) $in : (string) $in;

            case 'belongs_to_many':
                $options = self::options($field);

                return collect((array) $in)->map(fn ($v) => (int) $v)
                    ->filter(fn ($v) => array_key_exists($v, $options))->values()->all();

            case 'image':
                $file = $this->request->file($dot.'__upload');
                if ($file) {
                    $ok = $file->isValid()
                        && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)
                        && $file->getSize() <= 5 * 1024 * 1024;
                    if (! $ok) {
                        $this->fail($dot, 'Image invalide : JPG, PNG, WEBP, GIF ou SVG, 5 Mo au maximum.');

                        return $prev;
                    }
                    if ($this->request->boolean($dot.'__consent') === false && ! empty($field['consent'])) {
                        $this->fail($dot, "Cochez la case confirmant l'accord des personnes photographiées.");

                        return $prev;
                    }

                    return Media::store($file, $folder);
                }
                $kept = ! empty($input[$name.'__remove'])
                    ? null
                    : (is_string($in) && $in !== '' ? $in : (is_string($prev) && $prev !== '' ? $prev : null));
                if ($kept === null && $required) {
                    $this->fail($dot, 'Choisissez une image.');
                }

                return $kept;

            case 'file':
                // Document PDF : 10 Mo maximum (ou 'max_mb'), disque public, dossier « documents »
                $file = $this->request->file($dot.'__upload');
                $maxMb = (int) ($field['max_mb'] ?? 10);
                if ($file) {
                    $ok = $file->isValid()
                        && strtolower($file->getClientOriginalExtension()) === 'pdf'
                        && in_array($file->getMimeType(), ['application/pdf', 'application/x-pdf'], true)
                        && $file->getSize() <= $maxMb * 1024 * 1024
                        && file_get_contents($file->getRealPath(), false, null, 0, 5) === '%PDF-';
                    if (! $ok) {
                        $this->fail($dot, "Document invalide : fichier PDF, $maxMb Mo au maximum.");

                        return is_string($prev) ? $prev : null;
                    }

                    return Media::storeDocument($file, 'documents');
                }
                if (! empty($input[$name.'__remove'])) {
                    if ($required) {
                        $this->fail($dot, 'Ajoutez un document PDF.');
                    }

                    return null;
                }
                $kept = is_string($in) && $in !== '' ? $in : (is_string($prev) && $prev !== '' ? $prev : null);
                if ($kept === null && $required) {
                    $this->fail($dot, 'Ajoutez un document PDF.');
                }

                return $kept;

            case 'video':
                // Fichier vidéo MP4 / WebM / MOV : 200 Mo maximum (ou 'max_mb'), dossier « videos »
                $file = $this->request->file($dot.'__upload');
                $maxMb = (int) ($field['max_mb'] ?? 200);
                if ($file) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $ok = $file->isValid()
                        && in_array($ext, ['mp4', 'm4v', 'webm', 'mov'], true)
                        && in_array($file->getMimeType(), ['video/mp4', 'video/x-m4v', 'video/webm', 'video/quicktime'], true)
                        && $file->getSize() <= $maxMb * 1024 * 1024;
                    if (! $ok) {
                        $this->fail($dot, "Vidéo invalide : fichier MP4, WebM ou MOV, $maxMb Mo au maximum.");

                        return is_string($prev) ? $prev : null;
                    }

                    return Media::storeDocument($file, 'videos', $ext === 'm4v' ? 'mp4' : $ext);
                }
                if (! empty($input[$name.'__remove'])) {
                    return null;
                }

                return is_string($in) && $in !== '' ? $in : (is_string($prev) && $prev !== '' ? $prev : null);

            case 'group':
                if (! empty($field['optional']) && empty($in['_enabled'])) {
                    return null;
                }

                return $this->walk($field['fields'], is_array($in) ? $in : [], is_array($prev) ? $prev : [], $dot, $folder);

            case 'repeater':
                $rows = array_values(is_array($in) ? $in : []);
                $prevRows = array_values(is_array($prev) ? $prev : []);
                $min = $field['min'] ?? 0;
                $max = $field['max'] ?? 50;
                if (count($rows) < $min) {
                    $this->fail($dot, "Ajoutez au moins $min élément(s).");
                }
                if (count($rows) > $max) {
                    $this->fail($dot, "$max éléments au maximum.");
                    $rows = array_slice($rows, 0, $max);
                }
                $out = [];
                foreach ($rows as $i => $row) {
                    $out[] = $this->walk($field['fields'], is_array($row) ? $row : [], $prevRows[$i] ?? [], "$dot.$i", $folder);
                }

                return $out;
        }

        return $in;
    }
}
