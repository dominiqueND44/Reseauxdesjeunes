<?php

/*
 * Listes fermées partagées entre l'API, l'administration et le site React.
 * Ne pas modifier les clés : le site public les lit telles quelles.
 */

return [

    // Adresse du site public (CORS, liens « Voir sur le site »)
    'front_url' => env('FRONT_URL', 'http://localhost:5173'),

    // Adresse qui reçoit les idées de projet
    'team_email' => env('TEAM_EMAIL', 'contact@reseaudesjeunes-mgf-me.org'),

    'languages' => ['fr' => 'Français', 'en' => 'English'],

    'tones' => ['green' => 'Vert', 'yellow' => 'Jaune', 'red' => 'Rouge'],

    'icons' => [
        'people' => 'Personnes', 'balance' => 'Balance', 'heart' => 'Cœur', 'calendar' => 'Calendrier',
        'shield' => 'Bouclier', 'spark' => 'Étincelle', 'hand' => 'Main', 'megaphone' => 'Mégaphone',
        'home' => 'Maison', 'book' => 'Livre', 'umbrella' => 'Parapluie', 'flag' => 'Drapeau',
        'mind' => 'Esprit', 'globe' => 'Globe', 'check' => 'Coche', 'phone' => 'Téléphone',
        'mail' => 'E-mail', 'pin' => 'Repère',
    ],

    'social_networks' => ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'linkedin' => 'LinkedIn'],

    'post_networks' => ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn'],

    // Slugs fixes : ils correspondent au tracé de la carte du site
    'regions' => [
        'dakar' => 'Dakar', 'diourbel' => 'Diourbel', 'fatick' => 'Fatick', 'kaffrine' => 'Kaffrine',
        'kaolack' => 'Kaolack', 'kedougou' => 'Kédougou', 'kolda' => 'Kolda', 'louga' => 'Louga',
        'matam' => 'Matam', 'saint-louis' => 'Saint-Louis', 'sedhiou' => 'Sédhiou',
        'tambacounda' => 'Tambacounda', 'thies' => 'Thiès', 'ziguinchor' => 'Ziguinchor',
    ],

    'project_statuses' => ['en-cours' => 'En cours', 'realise' => 'Réalisé'],

    'news_statuses' => ['draft' => 'Brouillon', 'pending' => 'En relecture', 'published' => 'Publié'],

    'news_categories' => [
        'terrain' => ['fr' => 'Terrain', 'en' => 'Field'],
        'plaidoyer' => ['fr' => 'Plaidoyer', 'en' => 'Advocacy'],
        'formations' => ['fr' => 'Formations', 'en' => 'Training'],
        'evenements' => ['fr' => 'Événements', 'en' => 'Events'],
        'communiques' => ['fr' => 'Communiqués', 'en' => 'Press releases'],
        'portraits' => ['fr' => 'Portraits', 'en' => 'Portraits'],
    ],

    // Profils du cahier des charges (section 5.1)
    'roles' => [
        'admin' => 'Administrateur',
        'communication' => 'Responsable communication',
        'redacteur' => 'Rédacteur',
        'point_focal' => 'Point focal régional',
        'traducteur' => 'Traducteur',
    ],

    'block_types' => [
        'hero' => 'Grande bannière',
        'values' => 'Vision et valeurs',
        'key_figures' => 'Le Réseau en chiffres',
        'latest_news' => 'Dernières actualités',
        'domains' => "Domaines d'intervention",
        'featured_projects' => 'Projets à la une',
        'map' => 'Carte du Sénégal',
        'president' => 'Mot de la présidente',
        'social_feed' => 'Réseaux sociaux',
        'partners' => 'Partenaires',
        'project_idea' => 'Une idée de projet ?',
        'newsletter' => "Lettre d'information",
        'text_image' => 'Texte + photo',
        'timeline' => 'Historique',
        'gallery' => 'Galerie photos',
        'rich_text' => 'Texte',
        'quote' => 'Citation',
        'cta' => "Appel à l'action",
        'steps' => 'Étapes numérotées',
        'helplines' => "Numéros d'urgence",
        'faq' => 'Questions fréquentes',
        'documents' => 'Documents à télécharger',
        'video' => 'Vidéo',
        'page_links' => "Liens vers d'autres pages",
    ],

    // Images de bandeau par rubrique (premier segment de l'adresse) ; « default » sert partout ailleurs
    'banner_sections' => [
        'default' => 'Image par défaut',
        'le-reseau' => 'Le Réseau',
        'nos-actions' => 'Nos actions',
        'actualites' => 'Actualités',
        'ressources' => 'Ressources',
        's-engager' => "S'engager",
        'contact' => 'Contact',
        'besoin-d-aide' => "Besoin d'aide",
    ],

    'event_statuses' => ['draft' => 'Brouillon', 'published' => 'Publié'],

    'document_types' => [
        'rapport' => ['fr' => 'Rapport', 'en' => 'Report'],
        'guide' => ['fr' => 'Guide', 'en' => 'Guide'],
        'etude' => ['fr' => 'Étude', 'en' => 'Study'],
        'outil' => ['fr' => 'Outil', 'en' => 'Toolkit'],
        'presse' => ['fr' => 'Presse', 'en' => 'Press'],
        'autre' => ['fr' => 'Autre', 'en' => 'Other'],
    ],

    'job_types' => [
        'emploi' => ['fr' => 'Emploi', 'en' => 'Job'],
        'stage' => ['fr' => 'Stage', 'en' => 'Internship'],
        'benevolat' => ['fr' => 'Bénévolat', 'en' => 'Volunteering'],
        'consultance' => ['fr' => 'Consultance', 'en' => 'Consultancy'],
    ],

    'membership_types' => ['partenaire' => 'Partenaire', 'membre' => 'Membre', 'benevole' => 'Bénévole'],

    // Formulaire « S'engager » : type de structure d'un partenaire
    'partner_types' => [
        'ong' => 'ONG / association',
        'institution' => 'Institution publique',
        'bailleur' => 'Bailleur / fondation',
        'entreprise' => 'Entreprise',
        'media' => 'Média',
        'autre' => 'Autre',
    ],

    // Lien de sortie rapide (page « Besoin d'aide ») si rien n'est réglé
    'quick_exit_url' => 'https://www.google.com/search?q=m%C3%A9t%C3%A9o+dakar',
];
