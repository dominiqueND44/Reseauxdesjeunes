# Prompt — API Laravel pour le site public RJPAMGF/ME (React)

Tu développes le backend Laravel (API + back-office) du site du **Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants (RJPAMGF/ME)**, au Sénégal.

Le site public est **déjà fait en React** (Vite, React Router, i18next). Il ne contient aucun contenu en dur : tout vient de ton API. Ton travail est de produire une API qui respecte **exactement** le contrat ci-dessous, et un back-office qui permet de gérer ce contenu. **Ne change ni les noms de routes, ni les noms de champs, ni les formats** : le front les lit tels quels.

---

## 1. Règles générales de l'API

- **Base** : le front appelle `${VITE_API_URL}{route}`. Exemple : `VITE_API_URL=https://api.exemple.org/api` donne `GET https://api.exemple.org/api/settings`.
- **Langue** : le front ajoute toujours `lang=fr` ou `lang=en` à la requête, par exemple `/settings?lang=fr` ou `/news?limit=3&lang=en`.
  - L'API renvoie les textes **déjà traduits** dans la langue demandée : de simples chaînes, **pas** d'objets `{fr, en}`.
  - Si la traduction anglaise est vide, renvoie le français.
- **Format de réponse** : JSON. Le front accepte la donnée nue ou enveloppée dans `data` (il lit `json.data ?? json`). Les API Resources Laravel standard conviennent donc.
- **Codes HTTP** : le front considère comme une erreur tout statut hors 2xx. Erreurs et validations (422) doivent être renvoyées en JSON.
- **Images** : URL **absolues** (`https://…`), ou `null` s'il n'y en a pas. Quand une image vaut `null`, le front affiche un visuel provisoire. Ne renvoie jamais de chaîne vide à la place de `null`.
- **Dates** : format ISO `YYYY-MM-DD`.
- **Chemins internes** (`path`, `link`) : relatifs, **sans** la langue et **sans** slash initial. Exemples : `"nos-actions/domaines"`, et `""` pour l'accueil. Le front ajoute lui-même `/fr/` ou `/en/`.
- **CORS** : autorise l'origine du site public (le domaine du front, en production comme en développement : `http://localhost:5173`) pour `GET` et `POST`, avec l'en-tête `Content-Type: application/json`.
- **Hébergement** : mutualisé LWS. Le front est un build statique envoyé par FTP. Prévois l'API sur un sous-domaine ou sous `/api`.

---

## 2. Valeurs autorisées (listes fermées)

Le front n'affiche correctement que ces valeurs. Dans le back-office, propose-les en **listes déroulantes**, pas en saisie libre.

- **`tone`** (touche de couleur des visuels provisoires) : `green` | `yellow` | `red`
- **`icon`** (icônes dessinées dans le front) : `people`, `balance`, `heart`, `calendar`, `shield`, `spark`, `hand`, `megaphone`, `home`, `book`, `umbrella`, `flag`, `mind`, `globe`, `check`, `phone`, `mail`, `pin`
- **`network`** des réseaux sociaux (`settings.socials`) : `facebook` | `instagram` | `x` | `linkedin`
- **`network`** des publications (`social-posts`) : `facebook` | `instagram` | `linkedin`
- **Slugs des 14 régions** (fixes, ils correspondent au tracé de la carte) : `dakar`, `diourbel`, `fatick`, `kaffrine`, `kaolack`, `kedougou`, `kolda`, `louga`, `matam`, `saint-louis`, `sedhiou`, `tambacounda`, `thies`, `ziguinchor`
- **Types de blocs** de page : `hero`, `values`, `key_figures`, `latest_news`, `domains`, `featured_projects`, `map`, `president`, `social_feed`, `partners`, `project_idea`, `newsletter`

---

## 3. Routes et formats attendus

### `GET /settings`
Paramètres globaux : en-tête, pied de page, menu.
```json
{
  "site": {
    "name": "RJPAMGF/ME",
    "fullName": "Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants",
    "slogan": "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF"
  },
  "contact": {
    "address": "Ouest Foire, Cité Issa Rokhoulaye N/2, Dakar, Sénégal",
    "phone": "+221 77 579 01 19",
    "email": "contact@reseaudesjeunes-mgf-me.org",
    "whatsapp": "221775790119"
  },
  "socials": [
    { "network": "facebook", "label": "Facebook", "url": "https://www.facebook.com/RJMGF" }
  ],
  "menu": [
    { "label": "Accueil", "path": "" },
    {
      "label": "Le Réseau", "path": "le-reseau",
      "children": [ { "label": "Qui sommes-nous", "path": "le-reseau/qui-sommes-nous" } ]
    }
  ]
}
```
- `whatsapp` : numéro au format international, **chiffres seulement** (utilisé dans `https://wa.me/{whatsapp}`).
- `phone` : texte affiché, espaces autorisés.
- `menu` : deux niveaux au maximum. `children` est facultatif. L'ordre du tableau est l'ordre d'affichage. Le menu doit être éditable dans le back-office.

Menu actuel à reprendre comme contenu initial (seeder) :
- Accueil `""`
- Le Réseau `le-reseau` : Qui sommes-nous `le-reseau/qui-sommes-nous`, Mot de la présidente `le-reseau/mot-de-la-presidente`, Organigramme `le-reseau/organigramme`, Présence nationale `le-reseau/presence-nationale`, Associations membres `le-reseau/associations-membres`, Nos approches `le-reseau/nos-approches`, Nos politiques `le-reseau/nos-politiques`, Partenaires `le-reseau/partenaires`
- Nos actions `nos-actions` : Domaines d'intervention `nos-actions/domaines`, Projets en cours `nos-actions/projets-en-cours`, Projets réalisés `nos-actions/projets-realises`
- Actualités `actualites` : Articles `actualites`, Agenda `actualites/agenda`, Communiqués `actualites/communiques`, Réseaux sociaux `actualites/reseaux-sociaux`
- Ressources `ressources` : Documents `ressources/documents`, Photos `ressources/photos`, Vidéos `ressources/videos`, Espace presse `ressources/presse`
- S'engager `s-engager` : Devenir membre ou bénévole `s-engager/membre-benevole`, Recrutement `s-engager/recrutement`, Proposer une idée de projet `s-engager/idee-de-projet`
- Contact `contact`

### `GET /pages/{slug}` (aujourd'hui : `/pages/accueil`)
La page d'accueil est une **suite de blocs**. Dans le back-office, chaque bloc doit pouvoir être modifié, déplacé (l'ordre du tableau est l'ordre d'affichage) et masqué.
```json
{
  "slug": "accueil",
  "seo": { "title": "Accueil", "description": "…" },
  "blocks": [
    { "id": "b1", "type": "hero", "visible": true, "data": { } }
  ]
}
```
- `id` : identifiant unique et stable du bloc (chaîne ou nombre).
- `visible: false` masque le bloc. Tu peux aussi simplement ne pas renvoyer les blocs masqués.
- Le contenu de `data` dépend du `type` (section 4).

### `GET /news?limit=3`
Dernières actualités, de la plus récente à la plus ancienne, limitées à `limit`.
```json
[
  {
    "slug": "6-fevrier-tolerance-zero",
    "title": "6 février : les jeunes mobilisés pour la tolérance zéro aux MGF",
    "excerpt": "Causeries, émissions radio et marches…",
    "date": "2026-02-06",
    "category": "Événements",
    "region": "Kolda",
    "tone": "red",
    "image": null
  }
]
```
- `region` : nom affiché, ou `null`.
- Le front crée le lien `/{lang}/actualites/{slug}`.

### `GET /domains`
Les domaines d'intervention, dans l'ordre d'affichage (aujourd'hui 12, la liste doit rester éditable).
```json
[ { "slug": "egalite-des-genres", "icon": "balance", "title": "Égalité des genres" } ]
```
Lien créé par le front : `/{lang}/nos-actions/domaines/{slug}`.

Contenu initial : Égalité des genres (`balance`), Lutte contre les VBG (`shield`), Autonomisation des femmes et des filles (`spark`), Santé mère / enfant (`heart`), Abandon des MGF et des mariages d'enfants (`hand`), Engagement des jeunes (`megaphone`), Participation aux prises de décision (`people`), Santé communautaire (`home`), Santé de la reproduction des ados et jeunes (`book`), Protection des enfants (`umbrella`), Citoyenneté et civisme (`flag`), Santé mentale (`mind`).

### `GET /projects?featured=1&limit=3`
Projets « à la une ». Le paramètre `featured=1` filtre sur un booléen « à la une » géré dans le back-office.
```json
[
  {
    "slug": "dambe-funds-sahel",
    "title": "Dambé Funds Sahel",
    "donor": "Dambé Funds Sahel",
    "zone": "Sédhiou, Kolda",
    "status": "en-cours",
    "summary": "Activités communautaires pour l'abandon des MGF…",
    "tone": "green",
    "image": null
  }
]
```
- `zone` : texte, ou `null`.
- `status` : `en-cours` | `realise`. Il servira aux pages « Projets en cours » et « Projets réalisés ».
- Lien créé par le front : `/{lang}/nos-actions/projets/{slug}`.

### `GET /regions`
Toujours **les 14 régions** (section 2), même sans données.
```json
[ { "slug": "dakar", "focalPoint": null, "projectsCount": 0 } ]
```
- `focalPoint` : nom du point focal, ou `null` (le front affiche « À renseigner »).
- `projectsCount` : entier. Il peut être calculé à partir des projets liés à la région.
- Lien créé par le front : `/{lang}/le-reseau/presence-nationale/{slug}`.

### `GET /partners`
```json
[ { "name": "UNFPA", "logo": null, "url": null } ]
```
- `logo` : URL de l'image, ou `null` (le nom s'affiche alors à la place). `url` : lien externe, ou `null`.
- L'ordre du tableau est l'ordre d'affichage.

### `GET /social-posts?limit=6`
Dernières publications des réseaux sociaux, de la plus récente à la plus ancienne. Elles peuvent être saisies à la main dans le back-office ou importées.
```json
[
  {
    "id": "s1",
    "network": "facebook",
    "date": "2026-11-10",
    "text": "Retour en images sur la causerie communautaire…",
    "tone": "green",
    "image": null,
    "url": "https://www.facebook.com/…"
  }
]
```
- `url` : lien vers la publication. Si `null`, le front utilise l'URL du réseau définie dans `settings.socials`.

### `POST /forms/project-idea`
Formulaire « Une idée de projet ? ». Corps JSON envoyé par le front :
```json
{ "name": "…", "phone": "…", "email": "…", "message": "…", "website": "" }
```
- Obligatoires : `name`, `email` (adresse valide), `message`. Facultatif : `phone`.
- `website` est un **piège à robots** : s'il est rempli, ne rien enregistrer, mais répondre quand même 200.
- Réponse en cas de succès : `200` ou `201` avec du JSON, par exemple `{ "ok": true }`. Le front affiche alors son message de remerciement.
- Erreur : `422` en JSON. Le front affiche « L'envoi a échoué ».
- À prévoir : enregistrement en base, notification par e-mail à l'équipe, consultation dans le back-office, limitation du nombre d'envois (throttle).

### `POST /newsletter`
```json
{ "email": "…" }
```
- Succès : `200` ou `201` avec du JSON. Si l'adresse est déjà inscrite, réponds aussi avec un succès, sans révéler qu'elle existait.
- À prévoir : liste des inscrits exportable en CSV dans le back-office, et désinscription.

---

## 4. Contenu de `data` pour chaque type de bloc

Dans le back-office, tous les textes sont saisis en **FR et EN**. L'API renvoie uniquement la langue demandée.

**`hero`**
```json
{
  "eyebrow": "Depuis mai 2015, dans les 14 régions",
  "title": "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF",
  "highlight": "Avec les Jeunes",
  "text": "D'ici 2030, le Réseau contribue…",
  "primary": { "label": "Découvrir nos actions", "path": "nos-actions/domaines" },
  "secondary": { "label": "S'engager avec nous", "path": "s-engager/membre-benevole" },
  "image": null,
  "imageAlt": "",
  "badge": { "value": "2030", "text": "Objectif : zéro MGF, zéro mariage d'enfants" }
}
```
- `highlight` doit être un morceau **exact** du `title`, dans la même langue. Il est mis en valeur en jaune.
- Avec `image`, une photo s'affiche. Si elle vaut `null`, le front affiche une carte animée du Sénégal.
- `primary`, `secondary` et `badge` sont facultatifs (`null`).

**`values`**
```json
{ "eyebrow": "Vision et valeurs", "title": "Ce qui nous rassemble",
  "items": [ { "icon": "people", "title": "…", "text": "…" } ] }
```
4 éléments recommandés.

**`key_figures`**
```json
{ "title": "Le Réseau en chiffres",
  "items": [ { "value": 14, "label": "régions couvertes", "suffix": null } ] }
```
- `value` : **nombre entier**, animé par un compteur.
- `suffix` : facultatif, par exemple `"+"` ou `"%"`.
- 4 éléments recommandés.

**`latest_news`** : `{ "eyebrow": "Actualités", "title": "Dernières nouvelles du terrain", "limit": 3 }`

**`domains`** : `{ "eyebrow": "Nos actions", "title": "Nos domaines d'intervention" }`. La liste vient de `/domains`.

**`featured_projects`** : `{ "eyebrow": "Projets", "title": "Projets à la une" }`. Les projets viennent de `/projects`.

**`map`** : `{ "eyebrow": "Présence nationale", "title": "Présent dans les 14 régions du Sénégal", "text": "…" }`. Les données viennent de `/regions`.

**`president`**
```json
{ "eyebrow": "Mot de la présidente", "name": "Ndeye Farma NDAO", "role": "Présidente du Réseau",
  "quote": "Derrière chaque chiffre, il y a une vie…", "photo": null, "link": "le-reseau/mot-de-la-presidente" }
```
`name` ne se traduit pas. Sans `photo`, le front affiche les initiales.

**`social_feed`** : `{ "eyebrow": "Réseaux sociaux", "title": "Le Réseau en direct", "limit": 6 }`

**`partners`** : `{ "eyebrow": "Ils nous soutiennent", "title": "Partenaires et collaborateurs" }`. La liste vient de `/partners`.

**`project_idea`**
```json
{ "eyebrow": "Contact", "title": "Une idée de projet ? Parlons-en",
  "text": "Contactez-nous via le formulaire ci-dessous.", "success": "Merci. Nous vous recontacterons rapidement !" }
```

**`newsletter`**
```json
{ "title": "Restez informé·e", "text": "Recevez les actualités du Réseau…", "success": "Merci, votre inscription est enregistrée." }
```

Ordre actuel des blocs sur l'accueil : `hero`, `partners`, `values`, `key_figures`, `domains`, `featured_projects`, `map`, `latest_news`, `president`, `social_feed`, `project_idea`, `newsletter`.

---

## 5. Ce que le front gère seul (à ne pas mettre dans l'API)

- Les textes d'interface (« Lire plus », « Tout voir », « Envoyer », libellés des formulaires, etc.) : fichiers de traduction du front.
- Le tracé de la carte des 14 régions, les icônes et les décors (étoiles, trames, filet tricolore).
- Le bouton « Remonter » en bas à droite.
- La numérotation 01, 02… des cartes, déduite de l'ordre renvoyé.

---

## 6. Pages déjà liées par le front (routes à prévoir ensuite)

Ces liens existent déjà sur le site et affichent pour l'instant une page provisoire. Prévois les modèles et les routes d'API qui les alimenteront (le contrat de ces pages sera précisé à l'étape suivante) :
- toutes les entrées du menu (section 3) ;
- `actualites/{slug}`, `nos-actions/projets/{slug}`, `nos-actions/domaines/{slug}`, `le-reseau/presence-nationale/{region}` ;
- `recherche`, `besoin-d-aide`, `mentions-legales`, `confidentialite`, `cookies`, `conditions-utilisation`.

---

## 7. Livrables attendus

1. Migrations, modèles, relations et seeders avec le **contenu initial ci-dessus**, en FR et EN quand l'anglais est donné.
2. Les routes de la section 3, avec le filtre `lang` (repli sur le FR), `limit`, `featured`, et les formats exacts.
3. Un back-office (Filament ou équivalent) pour :
   - réglages, menu, blocs de l'accueil (ordre et visibilité), actualités, domaines, projets, régions et points focaux, partenaires, publications sociales ;
   - consultation des idées de projet et des inscrits à la newsletter.
4. Téléversement des images, avec génération d'URL absolues.
5. CORS, throttle sur les deux `POST`, réponses d'erreur en JSON.
6. Un test qui compare chaque route avec les exemples JSON de ce document (mêmes clés, mêmes types).
