# RJPAMGF/ME - API et espace d'administration (Laravel)

API lue par le site React + administration en Blade, aux couleurs du Réseau.
Ce dossier contient uniquement les fichiers du projet : on les copie dans un Laravel neuf.

## 1. Installer sur votre PC (PowerShell)

```powershell
cd "E:\NOS SITES"
composer create-project laravel/laravel rjpamgf-api
# Copier le contenu de ce dossier dans rjpamgf-api en remplaçant les fichiers existants
cd rjpamgf-api
Remove-Item tests\Unit\ExampleTest.php -ErrorAction SilentlyContinue
```

Dans `.env`, reprendre les lignes de `.env.rjpamgf.example` (base MySQL, FRONT_URL, compte admin...).
Créer la base `rjpamgf` dans MySQL (utf8mb4), puis :

```powershell
php artisan config:clear
php artisan migrate:fresh --seed
php artisan storage:link
php artisan test
php artisan serve
```

- Administration : http://localhost:8000/admin (compte défini dans ADMIN_EMAIL / ADMIN_PASSWORD)
- API : http://localhost:8000/api/settings?lang=fr

Côté React, dans `.env` du site : `VITE_API_URL=http://localhost:8000/api`, puis relancer `npm run dev`.

## 2. Contenu

| Élément | Où |
|---|---|
| Listes fermées (icônes, couleurs, régions, rôles, catégories) | `config/rjpamgf.php` |
| Formulaires des 12 blocs de l'accueil | `config/blocks.php` |
| Contenus gérés (actualités, projets, domaines, régions, partenaires, publications) | `config/admin_resources.php` |
| Bilingue FR / EN avec repli sur le français | `app/Support/Lang.php` |
| Images en URL absolues, retrait du GPS des JPG | `app/Support/Media.php` |
| Moteur des formulaires de l'administration | `app/Support/Fields.php` + `resources/views/admin/fields/field.blade.php` |
| Routes de l'API (contrat) | `routes/api.php`, `app/Http/Controllers/Api` |
| Contenu initial | `database/seeders/ContentSeeder.php` |
| Tests | `tests/Feature/ApiContractTest.php`, `tests/Feature/AdminTest.php` |

## 3. Profils (cahier des charges, 5.1)

| Profil | Droits |
|---|---|
| Administrateur | Tout, dont les comptes |
| Responsable communication | Tous les contenus, réglages, menu, messages ; publie |
| Rédacteur | Actualités, projets, domaines ; ses actualités passent « En relecture » |
| Point focal régional | Actualités de sa région seulement, validées avant publication |
| Traducteur | Version anglaise seulement (le français est en lecture seule) |

## 4. Mise en ligne sur LWS Performance

1. Créer le sous-domaine `api.reseaudesjeunes-mgf-me.org` et la base MySQL dans le panneau LWS.
2. Envoyer le projet (avec `vendor/`, après `composer install --no-dev --optimize-autoloader`) par FTP.
3. Faire pointer le sous-domaine sur le dossier `public/` du projet.
4. `.env` de production : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.reseaudesjeunes-mgf-me.org`,
   `FRONT_URL` et `CORS_ALLOWED_ORIGINS=https://reseaudesjeunes-mgf-me.org`, identifiants MySQL et SMTP LWS.
5. Lancer les migrations (terminal SSH LWS si disponible, sinon importer la base exportée en local).
6. Si les liens symboliques ne sont pas autorisés, remplacer `storage:link` par une copie : définir le disque public sur `public/storage`.
