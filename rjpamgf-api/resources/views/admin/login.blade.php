@use('App\Support\Icons')
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion - RJPAMGF/ME</title>
    <link rel="icon" href="{{ asset('assets-admin/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('assets-admin/admin.css') }}?v=10">
    @include('admin.theme')
</head>
<body class="login-page">
<button type="button" class="icon-btn theme-toggle login-theme" data-theme-toggle title="Mode sombre" aria-label="Activer le mode sombre">
    {{ Icons::svg('moon', 18, 'icon-moon') }}{{ Icons::svg('sun', 18, 'icon-sun') }}
</button>

<div class="login-split">
    {{-- Présentation --}}
    <aside class="login-intro" aria-labelledby="login-intro-title">
        <span class="login-intro__flag" aria-hidden="true"><span></span><span></span><span></span></span>

        <div class="login-intro__inner">
            <div class="login-intro__brand">
                <img src="{{ asset('assets-admin/logo.png') }}" alt="" width="64" height="40">
                <span><strong>RJPAMGF/ME</strong><small>Réseau des Jeunes</small></span>
            </div>

            <p class="login-intro__eyebrow">{{ "Espace d'administration" }}</p>
            <h2 id="login-intro-title" class="login-intro__title">Faites vivre le site du Réseau, depuis les 14 régions.</h2>
            <p class="login-intro__text">Réseau des Jeunes pour la Promotion de l'Abandon des Mutilations Génitales Féminines et des Mariages d'Enfants.</p>

            <ul class="login-intro__list">
                <li>{{ Icons::svg('news', 18) }}<span>Publier les actualités, communiqués et événements</span></li>
                <li>{{ Icons::svg('folder', 18) }}<span>Mettre à jour les projets, les régions et l'organigramme</span></li>
                <li>{{ Icons::svg('image', 18) }}<span>Partager photos, vidéos et documents</span></li>
                <li>{{ Icons::svg('inbox', 18) }}<span>Suivre les adhésions, idées de projets et inscriptions</span></li>
            </ul>

            <p class="login-intro__goal"><strong>2030</strong><span>Objectif : zéro MGF, zéro mariage d'enfants</span></p>
        </div>
    </aside>

    {{-- Formulaire --}}
    <main class="login">
        <form method="post" action="{{ route('admin.login.attempt') }}" class="login__card" novalidate>
            @csrf
            <img src="{{ asset('assets-admin/logo.png') }}" alt="RJPAMGF/ME" class="login__logo" width="120">
            <h1>Connexion</h1>
            <p class="login__intro">Accès réservé à l'équipe du Réseau. Utilisez l'adresse e-mail de votre compte.</p>

            @if ($errors->any())
                <div class="alert alert--error" role="alert">{{ Icons::svg('alert', 20) }}<div class="alert__body">{{ $errors->first() }}</div></div>
            @endif

            <div class="field">
                <label class="field__label" for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @class(['is-invalid' => $errors->has('email')])>
            </div>
            <div class="field">
                <label class="field__label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Rester connecté</label>
            <button class="btn btn--red btn--block">Se connecter</button>
            <p class="login__help">Mot de passe oublié ou pas encore de compte ? Contactez l'administrateur du Réseau.</p>
        </form>
        <p class="login__foot">&copy; {{ date('Y') }} RJPAMGF/ME</p>
    </main>
</div>
<script src="{{ asset('assets-admin/admin.js') }}?v=10"></script>
</body>
</html>
