# RJPAMGF/ME - Site public (React)

Site public du Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants.
React (Vite) + React Router + i18next (FR / EN). Styles écrits à la main, aux couleurs du logo
(vert dominant, jaune en accent, rouge réservé à « S'engager » et « Besoin d'aide »).
Polices : Montserrat (titres) et Inter (texte), chargées depuis Google Fonts dans `index.html`.

## Démarrer

```bash
npm install
npm run dev        # http://localhost:5173 (français) ; http://localhost:5173/en (anglais)
npm run build      # fichiers de production dans dist/
```

Sans `VITE_API_URL`, le site utilise les données de démonstration de `src/mocks/data.js`.
Avec l'API Laravel : copier `.env.example` en `.env` et renseigner l'adresse.

## Mise en ligne sur LWS Performance

1. `npm run build`
2. Envoyer le contenu de `dist/` (dont `.htaccess`) à la racine du site, par FTP (FileZilla).

## Organisation

| Dossier | Rôle |
|---|---|
| `src/api/client.js` | Accès à l'API Laravel (contrat des routes en tête de fichier) |
| `src/mocks/data.js` | Données de démonstration, au format exact de l'API |
| `src/blocks/` | Un composant par type de bloc géré dans le back-office |
| `src/components/layout/` | En-tête, menu, pied de page, bouton « Remonter », langues |
| `src/i18n/` | Textes de l'interface en français et en anglais |
| `src/styles/` | Charte (`tokens.css`), base, mise en page, accueil |
| `src/assets/senegal-regions.json` | Frontières des 14 régions (geoBoundaries, CC BY 4.0) |

## Blocs de la page d'accueil

`hero`, `values`, `key_figures`, `latest_news`, `domains`, `featured_projects`, `map`,
`president`, `social_feed`, `partners`, `project_idea`, `newsletter`.
L'ordre et la visibilité (`visible: false`) viennent du back-office.

## Accessibilité et protection

- Bouton « Remonter » qui apparaît après défilement, avec un anneau de progression de lecture.
- Navigation au clavier, lien d'évitement, contrastes, animations désactivées si l'utilisateur le demande.
