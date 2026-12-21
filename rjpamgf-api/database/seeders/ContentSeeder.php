<?php

namespace Database\Seeders;

use App\Models\Domain;
use App\Models\MenuItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Region;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Database\Seeder;

/**
 * Contenu initial : celui du contrat de l'API et des données de démonstration du site React.
 * Les textes définitifs viendront du ZIP de la cellule communication, saisis dans l'administration.
 */
class ContentSeeder extends Seeder
{
    private function t(string $fr, ?string $en = null): array
    {
        return ['fr' => $fr, 'en' => $en ?? ''];
    }

    public function run(): void
    {
        // Contenu de départ : seulement sur une base vide, pour ne rien dupliquer ni écraser
        if (Page::where('slug', 'accueil')->exists()) {
            return;
        }

        $this->settings();
        $this->menu();
        $regions = $this->regions();
        $this->domains();
        $projects = $this->projects($regions);
        $this->news($regions, $projects);
        $this->partners();
        $this->socialPosts();
        $this->homePage();
    }

    private function settings(): void
    {
        Setting::put('site', [
            'name' => 'RJPAMGF/ME',
            'fullName' => $this->t(
                "Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants",
                'Youth Network for the Promotion of the Abandonment of FGM and Child Marriage'
            ),
            'slogan' => $this->t(
                "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF",
                'With young people, for a Senegal free of child marriage and FGM'
            ),
        ]);

        Setting::put('contact', [
            'address' => 'Ouest Foire, Cité Issa Rokhoulaye N/2, Dakar, Sénégal',
            'phone' => '+221 77 579 01 19',
            'email' => 'contact@reseaudesjeunes-mgf-me.org',
            'whatsapp' => '221775790119',
        ]);

        Setting::put('socials', [
            ['network' => 'facebook', 'url' => 'https://www.facebook.com/RJMGF'],
            ['network' => 'instagram', 'url' => 'https://www.instagram.com/reseaudesjeunes_mgf_me/'],
            ['network' => 'x', 'url' => 'https://x.com/reseau_MGF_ME'],
            ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/in/r%C3%A9seau-des-jeunes-contre-les-mgf-et-me-074883181/'],
        ]);
    }

    private function menu(): void
    {
        $menu = [
            [['Accueil', 'Home'], '', []],
            [['Le Réseau', 'The Network'], 'le-reseau', [
                [['Qui sommes-nous', 'Who we are'], 'le-reseau/qui-sommes-nous'],
                [['Organigramme', 'Organisation chart'], 'le-reseau/organigramme'],
                [['Présence nationale', 'National presence'], 'le-reseau/presence-nationale'],
                [['Associations membres', 'Member associations'], 'le-reseau/associations-membres'],
                [['Nos approches', 'Our approaches'], 'le-reseau/nos-approches'],
                [['Nos politiques', 'Our policies'], 'le-reseau/nos-politiques'],
                [['Partenaires', 'Partners'], 'le-reseau/partenaires'],
            ]],
            [['Nos actions', 'Our work'], 'nos-actions', [
                [["Domaines d'intervention", 'Areas of work'], 'nos-actions/domaines'],
                [['Projets en cours', 'Current projects'], 'nos-actions/projets-en-cours'],
                [['Projets réalisés', 'Completed projects'], 'nos-actions/projets-realises'],
            ]],
            [['Actualités', 'News'], 'actualites', [
                [['Articles', 'Articles'], 'actualites'],
                [['Agenda', 'Events'], 'actualites/agenda'],
                [['Communiqués', 'Press releases'], 'actualites/communiques'],
                [['Réseaux sociaux', 'Social media'], 'actualites/reseaux-sociaux'],
            ]],
            [['Ressources', 'Resources'], 'ressources', [
                [['Documents', 'Documents'], 'ressources/documents'],
                [['Photos', 'Photos'], 'ressources/photos'],
                [['Vidéos', 'Videos'], 'ressources/videos'],
                [['Espace presse', 'Press area'], 'ressources/presse'],
            ]],
            [["S'engager", 'Get involved'], 's-engager', []],
            [['Contact', 'Contact'], 'contact', []],
        ];

        foreach ($menu as $i => [$label, $path, $children]) {
            $parent = MenuItem::create(['label' => $this->t(...$label), 'path' => $path, 'position' => $i]);
            foreach ($children as $j => [$cLabel, $cPath]) {
                MenuItem::create(['parent_id' => $parent->id, 'label' => $this->t(...$cLabel), 'path' => $cPath, 'position' => $j]);
            }
        }
    }

    /** @return array<string, Region> */
    private function regions(): array
    {
        $out = [];
        foreach (config('rjpamgf.regions') as $slug => $name) {
            $out[$slug] = Region::create(['slug' => $slug, 'name' => $name]);
        }

        return $out;
    }

    private function domains(): void
    {
        $items = [
            ['egalite-des-genres', 'balance', 'Égalité des genres', 'Gender equality'],
            ['lutte-contre-les-vbg', 'shield', 'Lutte contre les VBG', 'Fighting gender-based violence'],
            ['autonomisation', 'spark', 'Autonomisation des femmes et des filles', 'Empowering women and girls'],
            ['sante-mere-enfant', 'heart', 'Santé mère / enfant', 'Mother and child health'],
            ['abandon-mgf-mariages-enfants', 'hand', "Abandon des MGF et des mariages d'enfants", 'Ending FGM and child marriage'],
            ['engagement-des-jeunes', 'megaphone', 'Engagement des jeunes', 'Youth engagement'],
            ['participation-decisions', 'people', 'Participation aux prises de décision', 'Participation in decision-making'],
            ['sante-communautaire', 'home', 'Santé communautaire', 'Community health'],
            ['sraj', 'book', 'Santé de la reproduction des ados et jeunes', 'Adolescent and youth reproductive health'],
            ['protection-des-enfants', 'umbrella', 'Protection des enfants', 'Child protection'],
            ['citoyennete-civisme', 'flag', 'Citoyenneté et civisme', 'Citizenship and civic spirit'],
            ['sante-mentale', 'mind', 'Santé mentale', 'Mental health'],
        ];
        foreach ($items as $i => [$slug, $icon, $fr, $en]) {
            Domain::create(['slug' => $slug, 'icon' => $icon, 'title' => $this->t($fr, $en), 'position' => $i]);
        }
    }

    /** @return array<string, Project> */
    private function projects(array $regions): array
    {
        $out = [];

        $out['dambe'] = Project::create([
            'slug' => 'dambe-funds-sahel', 'title' => $this->t('Dambé Funds Sahel'), 'donor' => 'Dambé Funds Sahel',
            'zone' => 'Sédhiou, Kolda', 'status' => 'en-cours', 'tone' => 'green', 'featured' => true, 'position' => 0,
            'summary' => $this->t(
                "Activités communautaires pour l'abandon des MGF et des mariages d'enfants dans le Sud du pays.",
                'Community activities to end FGM and child marriage in the south of the country.'
            ),
        ]);
        $out['dambe']->regions()->attach([$regions['sedhiou']->id, $regions['kolda']->id]);

        $out['amplify'] = Project::create([
            'slug' => 'amplifychange', 'title' => $this->t('Projet AmplifyChange', 'AmplifyChange project'), 'donor' => 'AmplifyChange',
            'status' => 'en-cours', 'tone' => 'red', 'featured' => true, 'position' => 1,
            'summary' => $this->t(
                "Renforcement de l'action des jeunes pour les droits et la santé sexuelle et reproductive.",
                'Strengthening youth action for sexual and reproductive health and rights.'
            ),
        ]);

        $out['voix'] = Project::create([
            'slug' => 'voix-essentielles', 'title' => $this->t('Voix Essentielles', 'Essential Voices'), 'donor' => 'Voix Essentielles',
            'status' => 'en-cours', 'tone' => 'yellow', 'featured' => true, 'position' => 2,
            'summary' => $this->t(
                'Porter la voix des jeunes et des communautés dans le plaidoyer pour les droits des filles.',
                "Bringing the voices of young people and communities into advocacy for girls' rights."
            ),
        ]);

        // Autres projets cités sur le site actuel : fiches à compléter avec le ZIP
        $others = [
            ['pays-bas', 'Ambassade des Pays-Bas', 'en-cours'], ['tgg-alm', 'TGG-ALM', 'en-cours'],
            ['unfpa', 'UNFPA', 'en-cours'], ['cojss', 'COJSS', 'en-cours'], ['c-est-la-vie-2', "C'est la vie 2", 'en-cours'],
            ['waar-plus', 'WAAR+', 'en-cours'], ['crdi', 'CRDI', 'realise'], ['pfpc', 'PFPC', 'realise'],
            ['ceci', 'CECI Sénégal', 'realise'], ['filles-pas-epouses', 'Filles Pas Épouses', 'realise'],
            ['enda-coname', 'ENDA / CONAME', 'realise'], ['urgent-fund-africa', 'Urgent Fund Africa', 'realise'],
            ['equipop-ambassade-de-france', 'Equipop / Ambassade de France', 'realise'], ['ceforep', 'CEFOREP', 'realise'],
        ];
        $tones = ['green', 'yellow', 'red'];
        foreach ($others as $i => [$slug, $donor, $status]) {
            Project::create([
                'slug' => $slug, 'title' => $this->t($donor), 'donor' => $donor, 'status' => $status,
                'tone' => $tones[$i % 3], 'featured' => false, 'position' => 10 + $i,
            ]);
        }

        return $out;
    }

    private function news(array $regions, array $projects): void
    {
        News::create([
            'slug' => '6-fevrier-tolerance-zero',
            'title' => $this->t('6 février : les jeunes mobilisés pour la tolérance zéro aux MGF', '6 February: young people mobilised for zero tolerance of FGM'),
            'excerpt' => $this->t(
                "Causeries, émissions radio et marches de sensibilisation dans plusieurs régions à l'occasion de la Journée internationale.",
                'Talks, radio shows and awareness walks in several regions for the International Day.'
            ),
            'date' => '2026-02-06', 'category' => 'evenements', 'region_id' => $regions['kolda']->id,
            'tone' => 'red', 'status' => 'published',
        ]);
        News::create([
            'slug' => 'points-focaux-formation',
            'title' => $this->t('Renforcement des capacités des points focaux régionaux', 'Capacity building for regional focal points'),
            'excerpt' => $this->t(
                'Les cellules régionales se forment au plaidoyer communautaire et au principe « Ne pas nuire ».',
                'Regional units train in community advocacy and the « Do no harm » principle.'
            ),
            'date' => '2026-03-18', 'category' => 'formations', 'region_id' => $regions['dakar']->id,
            'tone' => 'green', 'status' => 'published',
        ]);
        News::create([
            'slug' => 'dambe-fund-sedhiou-kolda',
            'title' => $this->t('Dambé Fund Sahel : activités communautaires à Sédhiou et Kolda', 'Dambé Fund Sahel: community activities in Sédhiou and Kolda'),
            'excerpt' => $this->t(
                'Dialogues intergénérationnels avec les familles, les leaders religieux et coutumiers.',
                'Intergenerational dialogues with families, religious and traditional leaders.'
            ),
            'date' => '2026-04-22', 'category' => 'terrain', 'region_id' => $regions['sedhiou']->id,
            'project_id' => $projects['dambe']->id, 'tone' => 'yellow', 'status' => 'published',
        ]);
    }

    private function partners(): void
    {
        $names = [
            'Ambassade des Pays-Bas', 'AmplifyChange', 'UNFPA', 'CRDI', 'The Girl Generation', 'Equipop',
            'Speak Up Africa', 'CECI Sénégal', 'ENDA', 'CEFOREP', 'Urgent Fund Africa', 'Ambassade de France',
        ];
        foreach ($names as $i => $name) {
            Partner::create(['name' => $name, 'position' => $i]);
        }
    }

    private function socialPosts(): void
    {
        $posts = [
            ['facebook', '2026-11-10', 'Retour en images sur la causerie communautaire organisée avec les jeunes de la cellule régionale.', 'Photos from the community talk held with young people from the regional unit.', 'green'],
            ['instagram', '2026-11-08', "Nos jeunes leaders prêts pour les 16 jours d'activisme contre les violences basées sur le genre.", 'Our young leaders ready for the 16 days of activism against gender-based violence.', 'red'],
            ['linkedin', '2026-11-05', 'Le Réseau a pris part à un atelier national de plaidoyer sur les droits des filles.', "The Network took part in a national advocacy workshop on girls' rights.", 'yellow'],
            ['facebook', '2026-11-02', 'Réunion de coordination avec les points focaux des 14 régions.', 'Coordination meeting with focal points from the 14 regions.', 'yellow'],
            ['instagram', '2026-10-28', "Une génération libre et épanouie : c'est notre engagement.", 'A free and fulfilled generation: that is our commitment.', 'green'],
            ['linkedin', '2026-10-20', 'Nous recrutons des bénévoles pour nos prochaines campagnes. Rejoignez-nous !', 'We are recruiting volunteers for our next campaigns. Join us!', 'red'],
        ];
        foreach ($posts as [$network, $date, $fr, $en, $tone]) {
            SocialPost::create(['network' => $network, 'date' => $date, 'text' => $this->t($fr, $en), 'tone' => $tone]);
        }
    }

    private function homePage(): void
    {
        $page = Page::create([
            'slug' => 'accueil',
            'title' => $this->t('Accueil', 'Home'),
            'seo_description' => $this->t(
                "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF",
                'With young people, for a Senegal free of child marriage and FGM'
            ),
        ]);

        // Ordre du contrat : hero, partners, values, key_figures, domains, featured_projects,
        // map, latest_news, president, social_feed, project_idea, newsletter
        $blocks = [
            'hero' => [
                'eyebrow' => $this->t('Depuis mai 2015, dans les 14 régions', 'Since May 2015, in all 14 regions'),
                'title' => $this->t("Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF", 'With young people, for a Senegal free of child marriage and FGM'),
                'highlight' => $this->t('Avec les Jeunes', 'With young people'),
                'text' => $this->t(
                    "D'ici 2030, le Réseau contribue à l'élimination des mutilations génitales féminines et des mariages d'enfants, pour les droits des femmes et des filles, avec des jeunes citoyens engagés.",
                    'By 2030, the Network works to end female genital mutilation and child marriage, for the rights of women and girls, with engaged young citizens.'
                ),
                'primary' => ['label' => $this->t('Découvrir nos actions', 'Discover our work'), 'path' => 'nos-actions/domaines'],
                'secondary' => ['label' => $this->t("S'engager avec nous", 'Get involved'), 'path' => 's-engager'],
                'image' => null,
                'imageAlt' => $this->t('', ''),
                'badge' => ['value' => '2030', 'text' => $this->t("Objectif : zéro MGF, zéro mariage d'enfants", 'Goal: zero FGM, zero child marriage')],
            ],
            'partners' => [
                'eyebrow' => $this->t('Ils nous soutiennent', 'They support us'),
                'title' => $this->t('Partenaires et collaborateurs', 'Partners and collaborators'),
            ],
            'values' => [
                'eyebrow' => $this->t('Vision et valeurs', 'Vision and values'),
                'title' => $this->t('Ce qui nous rassemble', 'What brings us together'),
                'text' => $this->t(
                    "Né en mai 2015 à Dakar de la volonté de jeunes engagés, enregistré en 2016, le Réseau fédère aujourd'hui 31 associations membres. Il agit dans les 14 régions du Sénégal, à travers des cellules régionales animées par des points focaux.",
                    'Founded in May 2015 in Dakar by committed young people and registered in 2016, the Network now brings together 31 member associations. It works in all 14 regions of Senegal through regional units led by focal points.'
                ),
                'objectivesTitle' => $this->t('Nos objectifs', 'Our objectives'),
                'objectives' => [
                    ['text' => $this->t("Contribuer à l'élimination des MGF et des mariages d'enfants d'ici 2030.", 'Help end FGM and child marriage by 2030.')],
                    ['text' => $this->t('Mobiliser et former les jeunes comme acteurs du changement social.', 'Mobilise and train young people as agents of social change.')],
                    ['text' => $this->t("Promouvoir les droits, la santé et l'autonomie des femmes et des filles.", 'Promote the rights, health and empowerment of women and girls.')],
                    ['text' => $this->t('Dialoguer avec les familles, les leaders religieux et coutumiers et les autorités.', 'Engage families, religious and traditional leaders and authorities.')],
                ],
                'items' => [
                    ['icon' => 'people', 'image' => null, 'imageAlt' => $this->t(''), 'title' => $this->t('Ensemble vers un changement social', 'Together towards social change'),
                        'text' => $this->t('Des jeunes, des familles, des leaders religieux et coutumiers qui avancent ensemble.', 'Young people, families, religious and traditional leaders moving forward together.')],
                    ['icon' => 'balance', 'image' => null, 'imageAlt' => $this->t(''), 'title' => $this->t("La vision d'une société égalitaire", 'The vision of an equal society'),
                        'text' => $this->t('Une société où chaque fille grandit libre, protégée et respectée dans ses droits.', 'A society where every girl grows up free, protected and respected in her rights.')],
                    ['icon' => 'heart', 'image' => null, 'imageAlt' => $this->t(''), 'title' => $this->t('Au cœur de nos actions', 'At the heart of our work'),
                        'text' => $this->t("La dignité, la justice et l'éducation des filles guident chacune de nos interventions.", "Dignity, justice and girls' education guide every one of our actions.")],
                    ['icon' => 'calendar', 'image' => null, 'imageAlt' => $this->t(''), 'title' => $this->t('Depuis 2015', 'Since 2015'),
                        'text' => $this->t("Créé en mai 2015 à Dakar, enregistré en 2016, le Réseau agit aujourd'hui dans tout le pays.", 'Founded in May 2015 in Dakar and registered in 2016, the Network now works across the country.')],
                ],
            ],
            'key_figures' => [
                'title' => $this->t('Le Réseau en chiffres', 'The Network in figures'),
                'items' => [
                    ['value' => 14, 'suffix' => null, 'label' => $this->t('régions couvertes', 'regions covered')],
                    ['value' => 31, 'suffix' => null, 'label' => $this->t('associations membres', 'member associations')],
                    ['value' => 18, 'suffix' => null, 'label' => $this->t('projets menés', 'projects carried out')],
                    ['value' => 13, 'suffix' => null, 'label' => $this->t("domaines d'intervention", 'areas of work')],
                ],
            ],
            'domains' => [
                'title' => $this->t("Nos domaines d'intervention", 'Our areas of work'),
                'text' => $this->t('Les thématiques sur lesquelles le Réseau agit, avec les jeunes et les communautés.', 'The issues the Network works on, with young people and communities.'),
            ],
            'featured_projects' => [
                'eyebrow' => $this->t('Projets', 'Projects'),
                'title' => $this->t('Projets à la une', 'Featured projects'),
                'text' => $this->t('Des projets menés avec nos partenaires pour les droits des filles et des femmes.', 'Projects carried out with our partners for the rights of girls and women.'),
            ],
            'map' => [
                'eyebrow' => $this->t('Présence nationale', 'National presence'),
                'title' => $this->t('Présent dans les 14 régions du Sénégal', 'Present in all 14 regions of Senegal'),
                'text' => $this->t(
                    'Chaque région est animée par une cellule régionale et un point focal, en lien avec les Inspections régionales de la Jeunesse.',
                    'Each region is led by a regional unit and a focal point, working with the regional Youth Inspectorates.'
                ),
            ],
            'latest_news' => [
                'eyebrow' => $this->t('Actualités', 'News'),
                'title' => $this->t('Dernières nouvelles du terrain', 'Latest news from the field'),
                'text' => $this->t("Formations, causeries, plaidoyer : l'action du Réseau au plus près des communautés, dans les 14 régions.", "Training, community talks, advocacy: the Network's work close to communities across the 14 regions."),
                'limit' => 3,
            ],
            'president' => [
                'eyebrow' => $this->t('Mot de la présidente', 'Word from the President'),
                'name' => 'Ndeye Farma NDAO',
                'role' => $this->t('Présidente du Réseau', 'President of the Network'),
                'quote' => $this->t(
                    "Derrière chaque chiffre, il y a une vie. Ensemble, faisons en sorte que ces pratiques n'aient plus leur place dans nos communautés.",
                    'Behind every figure there is a life. Together, let us make sure these practices no longer have a place in our communities.'
                ),
                'photo' => null,
            ],
            'social_feed' => [
                'eyebrow' => $this->t('Réseaux sociaux', 'Social media'),
                'title' => $this->t('Le Réseau en direct', 'The Network live'),
                'limit' => 6,
            ],
            'project_idea' => [
                'eyebrow' => $this->t('Contact', 'Contact'),
                'title' => $this->t('Une idée de projet ? Parlons-en', "A project idea? Let's talk"),
                'text' => $this->t('Contactez-nous via le formulaire ci-dessous.', 'Contact us using the form below.'),
                'success' => $this->t('Merci. Nous vous recontacterons rapidement !', 'Thank you. We will get back to you shortly!'),
            ],
            'newsletter' => [
                'title' => $this->t('Restez informé·e', 'Stay informed'),
                'text' => $this->t('Recevez les actualités du Réseau et les dates des grandes campagnes.', "Receive the Network's news and the dates of major campaigns."),
                'success' => $this->t('Merci, votre inscription est enregistrée.', 'Thank you, you are subscribed.'),
            ],
        ];

        $i = 0;
        foreach ($blocks as $type => $data) {
            $page->blocks()->create(['uid' => 'b'.($i + 1), 'type' => $type, 'position' => $i, 'visible' => true, 'data' => $data]);
            $i++;
        }
    }
}
