<?php

/*
 * Formulaire de chaque type de bloc dans l'administration.
 * Types de champs :
 *  trans       texte court en FR et EN
 *  trans_area  texte long en FR et EN
 *  text        texte non traduit
 *  number      nombre entier
 *  path        lien interne relatif, sans langue ni slash initial (ex. nos-actions/domaines)
 *  image       image téléversée (URL absolue renvoyée par l'API)
 *  icon        icône parmi la liste fermée
 *  group       sous-formulaire ; avec 'optional' => true, il peut être désactivé (null)
 *  repeater    liste d'éléments (min / max)
 */

$link = [
    ['name' => 'label', 'type' => 'trans', 'label' => 'Texte du bouton', 'required' => true],
    ['name' => 'path', 'type' => 'path', 'label' => 'Lien interne', 'required' => true],
];

$headings = [
    ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
    ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
];

// Phrase sous le titre d'une section (accueil)
$intro = ['name' => 'text', 'type' => 'trans_area', 'label' => "Texte d'introduction", 'help' => 'Une ou deux phrases sous le titre de la section.'];

$blocks = [

    'hero' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'highlight', 'type' => 'trans', 'label' => 'Mot mis en valeur en jaune', 'help' => 'Doit être un morceau exact du titre, dans la même langue.'],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'primary', 'type' => 'group', 'label' => 'Bouton principal', 'optional' => true, 'fields' => $link],
        ['name' => 'secondary', 'type' => 'group', 'label' => 'Bouton secondaire', 'optional' => true, 'fields' => $link],
        ['name' => 'image', 'type' => 'image', 'label' => 'Photo', 'help' => 'Sans photo, le site affiche la carte animée du Sénégal.'],
        ['name' => 'imageAlt', 'type' => 'trans', 'label' => 'Description de la photo (accessibilité)'],
        ['name' => 'badge', 'type' => 'group', 'label' => 'Pastille', 'optional' => true, 'fields' => [
            ['name' => 'value', 'type' => 'text', 'label' => 'Valeur (ex. 2030)', 'required' => true],
            ['name' => 'text', 'type' => 'trans', 'label' => 'Texte', 'required' => true],
        ]],
    ],

    'values' => array_merge($headings, [
        array_merge($intro, ['label' => 'Présentation et historique', 'help' => 'Quelques phrases : création, parcours, présence du Réseau.']),
        ['name' => 'objectivesTitle', 'type' => 'trans', 'label' => 'Titre de la liste des objectifs', 'help' => 'Ex. « Nos objectifs ».'],
        ['name' => 'objectives', 'type' => 'repeater', 'label' => 'Objectifs du Réseau', 'max' => 8, 'help' => '3 ou 4 objectifs courts recommandés.', 'fields' => [
            ['name' => 'text', 'type' => 'trans', 'label' => 'Objectif', 'required' => true],
        ]],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Valeurs', 'min' => 1, 'max' => 8, 'help' => '4 éléments recommandés.', 'fields' => [
            ['name' => 'icon', 'type' => 'icon', 'label' => 'Icône', 'required' => true],
            ['name' => 'image', 'type' => 'image', 'label' => 'Photo (facultative)', 'help' => 'Format paysage 1200 x 750 px conseillé.'],
            ['name' => 'imageAlt', 'type' => 'trans', 'label' => 'Description de la photo (accessibilité)'],
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
            ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ]],
    ]),

    'key_figures' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Chiffres', 'min' => 1, 'max' => 6, 'help' => '4 éléments recommandés.', 'fields' => [
            ['name' => 'value', 'type' => 'number', 'label' => 'Valeur (nombre entier)', 'required' => true],
            ['name' => 'suffix', 'type' => 'text', 'label' => 'Suffixe (ex. + ou %)'],
            ['name' => 'label', 'type' => 'trans', 'label' => 'Libellé', 'required' => true],
        ]],
    ],

    'latest_news' => array_merge($headings, [
        $intro,
        ['name' => 'limit', 'type' => 'number', 'label' => "Nombre d'articles", 'required' => true, 'default' => 3],
    ]),

    // Titre encadré seul, comme sur le site actuel du Réseau (pas de surtitre)
    'domains' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        $intro,
    ],

    'featured_projects' => array_merge($headings, [$intro]),

    'map' => array_merge($headings, [
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
    ]),

    'president' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'name', 'type' => 'text', 'label' => 'Nom', 'required' => true],
        ['name' => 'role', 'type' => 'trans', 'label' => 'Fonction'],
        ['name' => 'quote', 'type' => 'trans_area', 'label' => 'Citation', 'required' => true],
        ['name' => 'photo', 'type' => 'image', 'label' => 'Photo', 'help' => 'Sans photo, le site affiche les initiales.'],
    ],

    'social_feed' => array_merge($headings, [
        $intro,
        ['name' => 'limit', 'type' => 'number', 'label' => 'Nombre de publications', 'required' => true, 'default' => 6],
    ]),

    'partners' => $headings,

    'project_idea' => array_merge($headings, [
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'success', 'type' => 'trans', 'label' => 'Message après envoi', 'required' => true],
    ]),

    'newsletter' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'success', 'type' => 'trans', 'label' => 'Message après inscription', 'required' => true],
    ],

    // Page « Qui sommes-nous ». Texte long en texte brut : le site découpe les paragraphes sur les lignes vides.
    'text_image' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte', 'required' => true, 'rows' => 8, 'help' => 'Laissez une ligne vide entre deux paragraphes.'],
        ['name' => 'image', 'type' => 'image', 'label' => 'Photo'],
        ['name' => 'imageAlt', 'type' => 'trans', 'label' => 'Description de la photo (accessibilité)'],
        ['name' => 'reverse', 'type' => 'checkbox', 'label' => 'Photo à gauche'],
    ],

    'timeline' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Étapes', 'min' => 1, 'max' => 10, 'fields' => [
            ['name' => 'year', 'type' => 'trans', 'label' => 'Année ou période', 'required' => true],
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
            ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ]],
    ],

    'gallery' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Photos', 'min' => 1, 'max' => 24, 'fields' => [
            ['name' => 'image', 'type' => 'image', 'label' => 'Photo', 'required' => true],
            ['name' => 'caption', 'type' => 'trans', 'label' => 'Légende'],
        ]],
    ],
    // Blocs utilisables sur n'importe quelle page
    'rich_text' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte', 'required' => true, 'rows' => 14, 'help' => 'Laissez une ligne vide entre deux paragraphes.'],
    ],

    'quote' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'quote', 'type' => 'trans_area', 'label' => 'Citation', 'required' => true],
        ['name' => 'name', 'type' => 'text', 'label' => 'Nom', 'required' => true],
        ['name' => 'role', 'type' => 'trans', 'label' => 'Fonction'],
        ['name' => 'photo', 'type' => 'image', 'label' => 'Photo', 'consent' => true],
    ],

    'cta' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'button', 'type' => 'group', 'label' => 'Bouton', 'fields' => [
            ['name' => 'label', 'type' => 'trans', 'label' => 'Texte du bouton'],
            ['name' => 'path', 'type' => 'text', 'label' => 'Adresse du site ou lien complet', 'help' => 'Ex. contact, ou https://wa.me/221775790119'],
        ]],
        ['name' => 'style', 'type' => 'select', 'label' => 'Couleur', 'options' => 'rjpamgf.tones', 'required' => true, 'default' => 'green'],
    ],

    'steps' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Étapes', 'min' => 1, 'max' => 8, 'fields' => [
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
            ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ]],
    ],

    'helplines' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'text', 'type' => 'trans_area', 'label' => 'Texte'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Numéros', 'min' => 1, 'max' => 8, 'fields' => [
            ['name' => 'number', 'type' => 'text', 'label' => 'Numéro', 'required' => true],
            ['name' => 'label', 'type' => 'trans', 'label' => 'Libellé', 'required' => true],
        ]],
    ],

    'faq' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Questions', 'min' => 1, 'max' => 20, 'fields' => [
            ['name' => 'question', 'type' => 'trans', 'label' => 'Question', 'required' => true],
            ['name' => 'answer', 'type' => 'trans_area', 'label' => 'Réponse', 'required' => true],
        ]],
    ],

    'documents' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Documents', 'min' => 1, 'max' => 20, 'fields' => [
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre', 'required' => true],
            ['name' => 'file', 'type' => 'file', 'label' => 'Document PDF', 'required' => true],
            ['name' => 'summary', 'type' => 'trans', 'label' => 'Résumé'],
        ]],
    ],

    'video' => [
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'url', 'type' => 'url', 'label' => 'Lien YouTube ou Vimeo', 'required' => true, 'video' => true],
        ['name' => 'caption', 'type' => 'trans', 'label' => 'Légende'],
    ],

    'page_links' => [
        ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre'],
        ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
        ['name' => 'items', 'type' => 'repeater', 'label' => 'Liens', 'min' => 1, 'max' => 8, 'fields' => [
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre'],
            ['name' => 'text', 'type' => 'trans', 'label' => 'Texte'],
            ['name' => 'path', 'type' => 'path', 'label' => 'Page du site'],
            ['name' => 'icon', 'type' => 'icon', 'label' => 'Icône'],
            ['name' => 'image', 'type' => 'image', 'label' => 'Image'],
        ]],
    ],
];

/*
 * Arrière-plan : ajouté à la fin des champs de TOUS les types de blocs (y compris ceux ajoutés plus tard).
 * Présenté dans une partie « Arrière-plan » en bas du formulaire (section => background).
 */
$background = [
    ['name' => 'backgroundImage', 'type' => 'image', 'label' => "Image d'arrière-plan de la section", 'section' => 'background',
        'help' => "Facultative. Format paysage, au moins 1920 x 1080 px, JPEG de moins de 500 Ko. Elle s'affiche en transparence derrière le contenu."],
    ['name' => 'backgroundOpacity', 'type' => 'number', 'label' => "Opacité de l'image (%)", 'section' => 'background', 'min' => 5, 'max' => 100,
        'help' => 'De 5 à 100. 20 par défaut : image discrète, texte bien lisible.'],
];

return array_map(fn (array $fields) => array_merge($fields, $background), $blocks);
