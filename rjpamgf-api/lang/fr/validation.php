<?php

/*
 * Messages de validation en français, renvoyés par l'API quand ?lang=fr (formulaires du site).
 * Seules les règles utilisées par les formulaires publics sont traduites ; les autres retombent sur l'anglais.
 */
return [
    'accepted' => 'Vous devez cocher cette case pour continuer.',
    'between' => [
        'numeric' => 'La valeur doit être comprise entre :min et :max.',
    ],
    'email' => 'Indiquez une adresse e-mail valide.',
    'in' => 'Choisissez une valeur dans la liste.',
    'integer' => 'Indiquez un nombre entier.',
    'max' => [
        'string' => 'Ce champ ne doit pas dépasser :max caractères.',
    ],
    'required' => 'Ce champ est obligatoire.',
    'required_if' => 'Ce champ est obligatoire.',
    'string' => 'Ce champ doit être un texte.',
    'url' => 'Indiquez une adresse internet valide (https://...).',

    'attributes' => [
        'name' => 'nom',
        'email' => 'adresse e-mail',
        'phone' => 'téléphone',
        'message' => 'message',
        'type' => 'type de demande',
        'region' => 'région',
        'age' => 'âge',
        'association' => 'association',
        'motivation' => 'motivations',
        'consent' => 'consentement',
        'organization' => 'structure',
        'organization_type' => 'type de structure',
        'organization_website' => 'site internet',
    ],
];
