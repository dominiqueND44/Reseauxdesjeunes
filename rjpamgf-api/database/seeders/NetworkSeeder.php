<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Policy;
use App\Models\TeamGroup;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/**
 * Rubrique « Le Réseau » : page Qui sommes-nous, politiques, organigramme.
 * Relançable : ne crée que ce qui manque et n'écrase jamais un contenu déjà saisi.
 * Textes repris des données de démonstration du site React (src/mocks/network.js).
 */
class NetworkSeeder extends Seeder
{
    private function t(string $fr, ?string $en = null): array
    {
        return ['fr' => $fr, 'en' => $en ?? ''];
    }

    public function run(): void
    {
        // La page « Qui sommes-nous » est créée par SitePagesSeeder avec whoWeAreBlocks()
        $this->policies();
        $this->team();
    }

    /** Blocs de départ de la page « Qui sommes-nous » (textes de src/mocks/network.js du site) */
    public static function whoWeAreBlocks(): array
    {
        $t = fn (string $fr, ?string $en = null): array => ['fr' => $fr, 'en' => $en ?? ''];

        return [
            ['text_image', [
                'eyebrow' => $t('Le Réseau', 'The Network'),
                'title' => $t('Des jeunes au cœur du changement', 'Young people at the heart of change'),
                'text' => $t(
                    "Le Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants (RJPAMGF/ME) rassemble des jeunes femmes et des jeunes hommes engagés pour les droits des filles et des femmes.\n\nCréé en mai 2015 à Dakar et enregistré en 2016, le Réseau agit aujourd'hui dans les 14 régions du Sénégal, aux côtés des familles, des leaders religieux et coutumiers, et des autorités locales.",
                    "The Youth Network for the Promotion of the Abandonment of FGM and Child Marriage (RJPAMGF/ME) brings together young women and men committed to the rights of girls and women.\n\nFounded in May 2015 in Dakar and registered in 2016, the Network now works in all 14 regions of Senegal, alongside families, religious and traditional leaders, and local authorities."
                ),
                'image' => null,
                'imageAlt' => $t(''),
                'reverse' => false,
            ]],
            ['key_figures', [
                'title' => $t('Le Réseau en chiffres', 'The Network in figures'),
                'items' => [
                    ['value' => 14, 'suffix' => null, 'label' => $t('régions couvertes', 'regions covered')],
                    ['value' => 31, 'suffix' => null, 'label' => $t('associations membres', 'member associations')],
                    ['value' => 18, 'suffix' => null, 'label' => $t('projets menés', 'projects carried out')],
                    ['value' => 13, 'suffix' => null, 'label' => $t("domaines d'intervention", 'areas of work')],
                ],
            ]],
            ['text_image', [
                'eyebrow' => $t('Notre mission', 'Our mission'),
                'title' => $t("Un Sénégal sans MGF ni mariage d'enfants d'ici 2030", 'A Senegal free of FGM and child marriage by 2030'),
                'text' => $t(
                    "Le Réseau contribue à l'élimination des mutilations génitales féminines et des mariages d'enfants en mobilisant les jeunes comme acteurs du changement social.\n\nIl informe, sensibilise et dialogue avec les communautés, forme ses membres au plaidoyer et accompagne les filles et les familles vers les services de protection.",
                    "The Network works to end female genital mutilation and child marriage by mobilising young people as agents of social change.\n\nIt informs, raises awareness and holds dialogues with communities, trains its members in advocacy, and directs girls and families to protection services."
                ),
                'image' => null,
                'imageAlt' => $t(''),
                'reverse' => true,
            ]],
            ['timeline', [
                'eyebrow' => $t('Notre histoire', 'Our story'),
                'title' => $t('Les grandes étapes', 'Key milestones'),
                'items' => [
                    ['year' => $t('2015', '2015'), 'title' => $t('Création à Dakar', 'Founded in Dakar'),
                        'text' => $t("Des jeunes se réunissent en mai 2015 pour porter ensemble la lutte contre les MGF et les mariages d'enfants.", 'Young people come together in May 2015 to lead the fight against FGM and child marriage.')],
                    ['year' => $t('2016', '2016'), 'title' => $t('Reconnaissance officielle', 'Official registration'),
                        'text' => $t('Le Réseau est enregistré et structure ses premières cellules régionales.', 'The Network is registered and sets up its first regional units.')],
                    ['year' => $t("Aujourd'hui", 'Today'), 'title' => $t('Présent dans les 14 régions', 'Present in all 14 regions'),
                        'text' => $t('Chaque région est animée par une cellule et un point focal, en lien avec les Inspections régionales de la Jeunesse.', 'Each region is led by a unit and a focal point, working with the regional Youth Inspectorates.')],
                    ['year' => $t('2030', '2030'), 'title' => $t('Notre objectif', 'Our goal'),
                        'text' => $t("Zéro MGF, zéro mariage d'enfants.", 'Zero FGM, zero child marriage.')],
                ],
            ]],
            ['gallery', [
                'eyebrow' => $t('En images', 'In pictures'),
                'title' => $t('Le Réseau sur le terrain', 'The Network in the field'),
                'text' => $t(''),
                'items' => [
                    ['image' => null, 'caption' => $t('Causerie communautaire', 'Community talk')],
                    ['image' => null, 'caption' => $t('Formation des points focaux', 'Focal point training')],
                    ['image' => null, 'caption' => $t('Marche de sensibilisation', 'Awareness walk')],
                    ['image' => null, 'caption' => $t('Dialogue avec les leaders', 'Dialogue with leaders')],
                    ['image' => null, 'caption' => $t('Émission radio', 'Radio show')],
                    ['image' => null, 'caption' => $t('Réunion de coordination', 'Coordination meeting')],
                ],
            ]],
        ];
    }

    private function policies(): void
    {
        $items = [
            ['protection-de-l-enfance', 'shield',
                $this->t("Politique de protection de l'enfance", 'Child protection policy'),
                $this->t('Les engagements du Réseau pour protéger les enfants et les jeunes avec qui il travaille.', "The Network's commitments to protect the children and young people it works with.")],
            ['ne-pas-nuire', 'hand',
                $this->t('Principe « Ne pas nuire »', '« Do no harm » principle'),
                $this->t('Agir sans exposer les filles, les familles ni les communautés à de nouveaux risques.', 'Acting without exposing girls, families or communities to new risks.')],
            ['genre-et-inclusion', 'balance',
                $this->t('Politique genre et inclusion', 'Gender and inclusion policy'),
                $this->t("L'égalité entre les femmes et les hommes dans la vie et les instances du Réseau.", 'Equality between women and men in the life and bodies of the Network.')],
        ];

        foreach ($items as $i => [$slug, $icon, $title, $summary]) {
            Policy::firstOrCreate(['slug' => $slug], [
                'icon' => $icon, 'title' => $title, 'summary' => $summary,
                'body' => null, 'file' => null, 'position' => $i, 'visible' => true,
            ]);
        }
    }

    private function team(): void
    {
        $groups = [
            ['presidence', $this->t('Présidence', 'Presidency')],
            ['bureau-executif', $this->t('Bureau exécutif', 'Executive board')],
            ['commissions', $this->t('Commissions', 'Committees')],
        ];
        // Chaque niveau est rattaché au précédent (à la création seulement : l'administration garde la main)
        $bySlug = [];
        $parentId = null;
        foreach ($groups as $i => [$slug, $title]) {
            $bySlug[$slug] = TeamGroup::firstOrCreate(['slug' => $slug], ['parent_id' => $parentId, 'title' => $title, 'position' => $i, 'visible' => true]);
            $parentId = $bySlug[$slug]->id;
        }

        // Seule personne connue : les autres membres seront saisis par le bureau
        TeamMember::firstOrCreate(
            ['team_group_id' => $bySlug['presidence']->id, 'name' => 'Ndeye Farma NDAO'],
            ['role' => $this->t('Présidente du Réseau', 'President of the Network'), 'is_lead' => true, 'position' => 0, 'visible' => true]
        );
    }
}
