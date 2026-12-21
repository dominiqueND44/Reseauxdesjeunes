<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Pages prévues par le site (bandeau, adresse, blocs de départ) et réglages par défaut.
 * Relançable : une page existante n'est jamais écrasée ; seuls ses champs encore vides sont complétés.
 * Les blocs de départ ne sont créés qu'à la création de la page.
 * Textes repris de src/i18n/fr.json et en.json du site React.
 */
class SitePagesSeeder extends Seeder
{
    private function t(string $fr, ?string $en = null): array
    {
        return ['fr' => $fr, 'en' => $en ?? ''];
    }

    public function run(): void
    {
        foreach ($this->pages() as $slug => $def) {
            $this->page($slug, $def);
        }
        $this->settings();
    }

    private function page(string $slug, array $def): void
    {
        $page = Page::where('slug', $slug)->first();

        if (! $page) {
            $page = Page::create([
                'slug' => $slug,
                'path' => $def['path'],
                'title' => $def['title'],
                'eyebrow' => $def['eyebrow'],
                'subtitle' => $def['subtitle'],
                'seo_description' => $def['seo'] ?? $def['subtitle'],
                'system' => true,
                'visible' => true,
            ]);
            foreach ($def['blocks'] ?? [] as $i => [$type, $data]) {
                $page->blocks()->create(['uid' => $page->nextBlockUid(), 'type' => $type, 'position' => $i, 'visible' => true, 'data' => $data]);
            }

            return;
        }

        // Page déjà là : on complète seulement ce qui manque
        $fill = ['system' => true];
        if ($page->path === null) {
            $fill['path'] = $def['path'];
        }
        foreach (['eyebrow', 'subtitle'] as $col) {
            if (trim((string) ($page->{$col}['fr'] ?? '')) === '' && trim($def[$col]['fr']) !== '') {
                $fill[$col] = $def[$col];
            }
        }
        if (trim((string) ($page->seo_description['fr'] ?? '')) === '' && trim(($def['seo'] ?? $def['subtitle'])['fr']) !== '') {
            $fill['seo_description'] = $def['seo'] ?? $def['subtitle'];
        }
        $page->update($fill);
    }

    private function settings(): void
    {
        $defaults = [
            'banners' => array_merge(array_fill_keys(array_keys(config('rjpamgf.banner_sections')), null), ['opacity' => 20]),
            'footer' => $this->footerDefaults(),
            'help' => ['quickExitUrl' => config('rjpamgf.quick_exit_url')],
            'press' => ['name' => null, 'email' => null, 'phone' => null],
            'seo' => ['defaultImage' => null],
        ];
        // Réglage absent : créé ; réglage existant : seules les clés manquantes sont ajoutées, rien n'est écrasé
        foreach ($defaults as $key => $value) {
            $current = Setting::where('key', $key)->value('value');
            if (! is_array($current)) {
                Setting::put($key, $value);
            } elseif ($missing = array_diff_key($value, $current)) {
                Setting::put($key, $current + $missing);
            }
        }
    }

    /** Pied de page de départ : textes actuels du site React (src/i18n/fr.json et en.json) */
    private function footerDefaults(): array
    {
        $link = fn (string $fr, string $en, string $path) => ['label' => $this->t($fr, $en), 'path' => $path];

        return [
            'ctaTitle' => $this->t(''),
            'ctaButton' => $link("S'engager", 'Get involved', 's-engager'),
            'logo' => null,
            'about' => $this->t(
                "Réseau de jeunes engagés dans les 14 régions du Sénégal pour l'abandon des mutilations génitales féminines et des mariages d'enfants.",
                "A network of young people in Senegal's 14 regions working to end female genital mutilation and child marriage."
            ),
            'linksTitle' => $this->t('Liens rapides', 'Quick links'),
            'links' => [],
            'contactTitle' => $this->t('Contact', 'Contact'),
            'followTitle' => $this->t('Suivez-nous', 'Follow us'),
            'help' => $link("Besoin d'aide ?", 'Need help?', 'besoin-d-aide'),
            'copyright' => $this->t('© {annee} RJPAMGF/ME. Tous droits réservés.', '© {annee} RJPAMGF/ME. All rights reserved.'),
            'legalLinks' => [
                $link('Mentions légales', 'Legal notice', 'mentions-legales'),
                $link('Confidentialité', 'Privacy', 'confidentialite'),
                $link('Cookies', 'Cookies', 'cookies'),
                $link("Conditions d'utilisation", 'Terms of use', 'conditions-utilisation'),
            ],
        ];
    }

    /** Mot de la présidente : repris du bloc « president » de l'accueil */
    private function presidentQuote(): array
    {
        $data = PageBlock::where('type', 'president')
            ->whereHas('page', fn ($q) => $q->where('slug', 'accueil'))
            ->value('data') ?? [];

        return [
            'eyebrow' => $this->t('Mot de la présidente', 'Word from the President'),
            'quote' => $data['quote'] ?? $this->t('Citation à venir.', 'Quote coming soon.'),
            'name' => $data['name'] ?? 'Ndeye Farma NDAO',
            'role' => $data['role'] ?? $this->t('Présidente du Réseau', 'President of the Network'),
            'photo' => $data['photo'] ?? null,
        ];
    }

    private function richText(string $fr, string $en): array
    {
        return ['rich_text', ['eyebrow' => $this->t(''), 'title' => $this->t(''), 'text' => $this->t($fr, $en)]];
    }

    private function projectIdea(array $eyebrow, array $title, array $text, array $success): array
    {
        return ['project_idea', ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $text, 'success' => $success]];
    }

    private function pages(): array
    {
        $news = $this->t('Actualités', 'News');
        $work = $this->t('Nos actions', 'Our work');
        $network = $this->t('Le Réseau', 'The Network');
        $resources = $this->t('Ressources', 'Resources');
        $none = $this->t('');
        $legal = $this->richText('Texte à fournir.', 'Text to be provided.');

        $p = fn (string $path, array $title, array $eyebrow, array $subtitle, array $blocks = [], ?array $seo = null) => compact('path', 'title', 'eyebrow', 'subtitle', 'blocks', 'seo');

        return [
            'accueil' => $p('', $this->t('Accueil', 'Home'), $none,
                $this->t("Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF", 'With young people, for a Senegal free of child marriage and FGM')),

            'actualites' => $p('actualites', $news, $news,
                $this->t('Les nouvelles du terrain, les formations, les événements et les prises de parole du Réseau dans les 14 régions.', 'Field news, training, events and statements from the Network across the 14 regions.')),
            'communiques' => $p('actualites/communiques', $this->t('Communiqués', 'Press releases'), $news,
                $this->t('Les communiqués et prises de position officielles du Réseau.', "The Network's press releases and official statements.")),
            'reseaux-sociaux' => $p('actualites/reseaux-sociaux', $this->t('Réseaux sociaux', 'Social media'), $news,
                $this->t('Toutes les publications du Réseau sur Facebook, Instagram, LinkedIn et X.', "All the Network's posts on Facebook, Instagram, LinkedIn and X.")),
            'agenda' => $p('actualites/agenda', $this->t('Agenda', 'Events'), $news,
                $this->t('Les rencontres, formations et événements à venir du Réseau.', 'Upcoming meetings, training sessions and events of the Network.')),

            'domaines' => $p('nos-actions/domaines', $this->t("Domaines d'intervention", 'Areas of work'), $work,
                $this->t('Les thématiques sur lesquelles le Réseau agit, avec les jeunes et les communautés.', 'The issues the Network works on, with young people and communities.')),
            'projets-en-cours' => $p('nos-actions/projets-en-cours', $this->t('Projets en cours', 'Current projects'), $work,
                $this->t('Les projets que le Réseau mène actuellement avec ses partenaires.', 'The projects the Network is currently running with its partners.')),
            'projets-realises' => $p('nos-actions/projets-realises', $this->t('Projets réalisés', 'Completed projects'), $work,
                $this->t('Les projets menés à leur terme par le Réseau et ses partenaires.', 'Projects completed by the Network and its partners.')),

            'qui-sommes-nous' => $p('le-reseau/qui-sommes-nous', $this->t('Qui sommes-nous', 'Who we are'), $network,
                $this->t('Un réseau de jeunes engagés pour les droits des filles et des femmes, dans les 14 régions du Sénégal.', 'A network of young people committed to the rights of girls and women, in all 14 regions of Senegal.'),
                NetworkSeeder::whoWeAreBlocks(),
                $this->t("Un réseau de jeunes engagés dans les 14 régions du Sénégal pour l'abandon des mutilations génitales féminines et des mariages d'enfants.", "A network of young people in Senegal's 14 regions working to end female genital mutilation and child marriage.")),
            'mot-de-la-presidente' => $p('le-reseau/mot-de-la-presidente', $this->t('Mot de la présidente', 'Word from the President'), $network,
                $this->t('Le message de la présidente du Réseau.', "A message from the Network's President."),
                [['quote', $this->presidentQuote()], $this->richText('Texte complet à venir.', 'Full text coming soon.')]),
            'organigramme' => $p('le-reseau/organigramme', $this->t('Organigramme', 'Organisation chart'), $network,
                $this->t('Les femmes et les hommes qui animent le Réseau, de la présidence au bureau et aux commissions.', 'The women and men who run the Network, from the presidency to the board and committees.')),
            'presence-nationale' => $p('le-reseau/presence-nationale', $this->t('Présence nationale', 'National presence'), $network,
                $this->t('Le Réseau agit dans les 14 régions du Sénégal, à travers des cellules régionales animées par des points focaux.', 'The Network works in all 14 regions of Senegal, through regional units led by focal points.'),
                [['map', [
                    'eyebrow' => $this->t('Carte', 'Map'),
                    'title' => $this->t('Les 14 régions du Sénégal', 'The 14 regions of Senegal'),
                    'text' => $this->t('Choisissez une région pour connaître son point focal et les projets qui y sont menés.', 'Choose a region to see its focal point and the projects carried out there.'),
                ]]]),
            'associations-membres' => $p('le-reseau/associations-membres', $this->t('Associations membres', 'Member associations'), $network,
                $this->t('Les associations qui composent le Réseau dans les régions.', 'The associations that make up the Network across the regions.')),
            'nos-approches' => $p('le-reseau/nos-approches', $this->t('Nos approches', 'Our approaches'), $network,
                $this->t('Comment le Réseau agit avec les jeunes, les familles et les communautés.', 'How the Network works with young people, families and communities.')),
            'nos-politiques' => $p('le-reseau/nos-politiques', $this->t('Nos politiques', 'Our policies'), $network,
                $this->t("Les règles et engagements qui encadrent l'action du Réseau, de ses membres et de ses partenaires.", 'The rules and commitments that frame the work of the Network, its members and its partners.')),
            'partenaires' => $p('le-reseau/partenaires', $this->t('Partenaires', 'Partners'), $network,
                $this->t("Les institutions, organisations et bailleurs qui soutiennent l'action du Réseau.", "The institutions, organisations and donors supporting the Network's work.")),

            'documents' => $p('ressources/documents', $this->t('Documents', 'Documents'), $resources,
                $this->t('Rapports, guides et études publiés par le Réseau.', 'Reports, guides and studies published by the Network.')),
            'photos' => $p('ressources/photos', $this->t('Photos', 'Photos'), $resources,
                $this->t('Le Réseau en images, sur le terrain.', 'The Network in pictures, in the field.')),
            'videos' => $p('ressources/videos', $this->t('Vidéos', 'Videos'), $resources,
                $this->t('Reportages, témoignages et prises de parole en vidéo.', 'Reports, testimonies and statements on video.')),
            'espace-presse' => $p('ressources/presse', $this->t('Espace presse', 'Press area'), $resources,
                $this->t('Communiqués, revue de presse et contact pour les journalistes.', 'Press releases, press coverage and contact for journalists.')),

            's-engager' => $p('s-engager', $this->t('Devenir partenaire', 'Become a partner'), $this->t("S'engager", 'Get involved'),
                $this->t("ONG, institution, bailleur, entreprise ou média : inscrivez votre structure et agissons ensemble pour un Sénégal sans mariage d'enfants ni MGF.", "NGO, institution, donor, company or media: sign up your organisation and let's act together for a Senegal free of child marriage and FGM.")),

            'contact' => $p('contact', $this->t('Contact', 'Contact'), $this->t('Nous joindre', 'Get in touch'),
                $this->t('Une question, une proposition de partenariat, une demande de la presse ? Écrivez-nous ou appelez-nous.', 'A question, a partnership proposal, a press enquiry? Write to us or call us.'),
                [$this->projectIdea(
                    $this->t('Formulaire', 'Form'),
                    $this->t('Écrivez-nous', 'Write to us'),
                    $this->t('Nous répondons à chaque message, en général sous quelques jours.', 'We answer every message, usually within a few days.'),
                    $this->t('Merci, votre message a bien été envoyé. Nous vous répondrons rapidement.', 'Thank you, your message has been sent. We will get back to you shortly.'),
                )]),
            'besoin-d-aide' => $p('besoin-d-aide', $this->t("Besoin d'aide ?", 'Need help?'), $this->t('Écoute et orientation', 'Listening and guidance'),
                $this->t("Vous êtes menacée de mutilation ou de mariage forcé, ou vous vous inquiétez pour une fille de votre entourage ? Vous n'êtes pas seule. Voici vers qui vous tourner.", 'Are you at risk of mutilation or forced marriage, or worried about a girl close to you? You are not alone. Here is who you can turn to.'),
                $this->helpBlocks()),

            'recherche' => $p('recherche', $this->t('Recherche', 'Search'), $none,
                $this->t('Trouvez une actualité, un projet, un document ou une page du site.', 'Find a news item, a project, a document or a page of the site.')),
            'mentions-legales' => $p('mentions-legales', $this->t('Mentions légales', 'Legal notice'), $none,
                $this->t('Informations légales sur le site du Réseau.', "Legal information about the Network's website."), [$legal]),
            'confidentialite' => $p('confidentialite', $this->t('Confidentialité', 'Privacy'), $none,
                $this->t('Comment le Réseau protège vos données personnelles.', 'How the Network protects your personal data.'), [$legal]),
            'cookies' => $p('cookies', $this->t('Cookies', 'Cookies'), $none,
                $this->t('Les cookies utilisés sur ce site et vos choix.', 'The cookies used on this site and your choices.'), [$legal]),
            'conditions-utilisation' => $p('conditions-utilisation', $this->t("Conditions d'utilisation", 'Terms of use'), $none,
                $this->t("Les règles d'utilisation de ce site.", 'The rules for using this site.'), [$legal]),
        ];
    }

    /** Page « Besoin d'aide ? » : numéros d'urgence, démarches, contact discret */
    private function helpBlocks(): array
    {
        $whatsapp = Setting::get('contact', [])['whatsapp'] ?? '221775790119';

        return [
            ['helplines', [
                'title' => $this->t('En cas de danger immédiat', 'In immediate danger'),
                'text' => $this->t("Appelez sans attendre l'un de ces numéros gratuits.", 'Call one of these free numbers right away.'),
                'items' => [
                    ['number' => '116', 'label' => $this->t("Ligne verte pour la protection de l'enfant", 'Child protection helpline')],
                    ['number' => '17', 'label' => $this->t('Police secours', 'Police emergency')],
                    ['number' => '1515', 'label' => $this->t('SAMU national', 'National ambulance service (SAMU)')],
                    ['number' => '18', 'label' => $this->t('Sapeurs-pompiers', 'Fire and rescue')],
                ],
            ]],
            ['steps', [
                'eyebrow' => $this->t('Que faire ?', 'What to do?'),
                'title' => $this->t('Les premières démarches', 'First steps'),
                'items' => [
                    ['title' => $this->t('Parlez-en à une personne de confiance', 'Talk to someone you trust'),
                        'text' => $this->t('Une enseignante, une sage-femme, un membre de votre famille, une amie : partager ce que vous vivez est un premier pas pour être protégée.', 'A teacher, a midwife, a family member, a friend: sharing what you are going through is a first step towards being protected.')],
                    ['title' => $this->t('Rapprochez-vous des services de protection', 'Reach out to protection services'),
                        'text' => $this->t("Les services de l'Action éducative en milieu ouvert (AEMO), les centres conseil ado et les maisons de justice peuvent vous écouter et vous accompagner.", 'Open-environment educational services (AEMO), youth counselling centres and justice centres can listen to you and support you.')],
                    ['title' => $this->t('Faites-vous soigner', 'Get medical care'),
                        'text' => $this->t('Si vous avez subi des violences, rendez-vous dans le poste ou le centre de santé le plus proche. Les soins et l\'écoute sont confidentiels.', 'If you have suffered violence, go to the nearest health post or health centre. Care and counselling are confidential.')],
                    ['title' => $this->t('Contactez le Réseau', 'Contact the Network'),
                        'text' => $this->t('Les points focaux du Réseau, présents dans les 14 régions, peuvent vous orienter vers les bons interlocuteurs, en toute discrétion.', "The Network's focal points, present in all 14 regions, can direct you to the right people, discreetly.")],
                ],
            ]],
            ['cta', [
                'title' => $this->t('Joindre le Réseau en toute discrétion', 'Reach the Network discreetly'),
                'text' => $this->t('Écrivez-nous sur WhatsApp ou appelez-nous. Votre message reste confidentiel.', 'Message us on WhatsApp or call us. Your message remains confidential.'),
                'button' => ['label' => $this->t('Écrire sur WhatsApp', 'Message us on WhatsApp'), 'path' => 'https://wa.me/'.preg_replace('/\D+/', '', (string) $whatsapp)],
                'style' => 'green',
            ]],
        ];
    }
}
