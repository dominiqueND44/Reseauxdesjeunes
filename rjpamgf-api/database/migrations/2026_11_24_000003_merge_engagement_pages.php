<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Rubrique « S'engager » réduite à une seule page d'inscription (partenaires, membres, bénévoles).
 * Les pages Recrutement et Idée de projet disparaissent ; les liens existants pointent vers /s-engager.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $oldPaths = ['s-engager/membre-benevole', 's-engager/recrutement', 's-engager/idee-de-projet'];

    public function up(): void
    {
        $now = now();

        // La page « Devenir membre ou bénévole » devient la page « S'engager »
        if (! DB::table('pages')->where('slug', 's-engager')->exists()) {
            DB::table('pages')->where('slug', 'membre-benevole')->update([
                'slug' => 's-engager',
                'path' => 's-engager',
                'title' => json_encode(['fr' => "S'engager", 'en' => 'Get involved'], JSON_UNESCAPED_UNICODE),
                'eyebrow' => json_encode(['fr' => 'Rejoindre le Réseau', 'en' => 'Join the Network'], JSON_UNESCAPED_UNICODE),
                'subtitle' => json_encode([
                    'fr' => 'Partenaire, membre ou bénévole : choisissez votre façon de vous engager à nos côtés et inscrivez-vous en quelques minutes.',
                    'en' => 'Partner, member or volunteer: choose how you want to get involved with us and sign up in a few minutes.',
                ], JSON_UNESCAPED_UNICODE),
                'updated_at' => $now,
            ]);
        }
        DB::table('pages')->whereIn('slug', ['recrutement', 'idee-de-projet'])->delete();

        // Menu : « S'engager » devient un lien direct, sans sous-menu
        $engageIds = DB::table('menu_items')->whereNull('parent_id')->where('path', 's-engager')->pluck('id');
        DB::table('menu_items')->whereIn('parent_id', $engageIds)->delete();

        // Liens enregistrés dans les réglages et les blocs (boutons, pied de page...)
        foreach (['settings' => 'value', 'page_blocks' => 'data'] as $table => $column) {
            DB::table($table)->whereNotNull($column)->orderBy('id')->each(function ($row) use ($table, $column) {
                $value = $this->replacePaths((string) $row->{$column});
                if ($value !== $row->{$column}) {
                    DB::table($table)->where('id', $row->id)->update([$column => $value]);
                }
            });
        }

        Cache::flush();
    }

    private function replacePaths(string $json): string
    {
        foreach ($this->oldPaths as $path) {
            $json = str_replace(['"'.$path.'"', '"'.str_replace('/', '\/', $path).'"'], '"s-engager"', $json);
        }

        return $json;
    }

    public function down(): void
    {
        // Pages et liens supprimés : pas de retour automatique (relancer SitePagesSeeder si besoin)
    }
};
