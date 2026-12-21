@use('App\Support\Icons')
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administration') - RJPAMGF/ME</title>
    <link rel="icon" href="{{ asset('assets-admin/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('assets-admin/admin.css') }}?v=10">
    @include('admin.theme')
</head>
<body>
@php
    $user = auth()->user();
    // Pages : l'accueil a son raccourci ; les autres sont dans « Pages du site »
    $canPages = $user->hasRole('admin', 'communication', 'traducteur');
    $routePage = request()->route('page');
    $routePage = $routePage instanceof \App\Models\Page ? $routePage : null;
    $currentPageSlug = $routePage?->slug ?? request()->route('block')?->page?->slug;
    $onPages = request()->routeIs('admin.pages.*') || (request()->routeIs('admin.blocks.*') && $currentPageSlug !== 'accueil');
    $groups = ['Site' => [
        ['Tableau de bord', 'dashboard', route('admin.dashboard'), request()->routeIs('admin.dashboard'), true],
        ["Page d'accueil", 'home', route('admin.blocks.index', 'accueil'), request()->routeIs('admin.blocks.*') && $currentPageSlug === 'accueil', $canPages],
        ['Pages du site', 'book', route('admin.pages.index'), $onPages, $canPages],
    ]];
    // Rubriques regroupées comme le menu du site
    foreach (config('admin_resources') as $key => $res) {
        $groups[$res['nav'] ?? 'Contenus'][] = [$res['label'], $res['icon'] ?? 'folder', route('admin.resource.index', $key), request()->route('resource') === $key, $user->hasRole(...$res['roles'])];
    }
    $nav2 = [
        ['Statistiques', 'chart', route('admin.stats.index'), request()->routeIs('admin.stats.*'), $user->hasRole('admin', 'communication')],
        ['Idées de projet', 'inbox', route('admin.ideas.index'), request()->routeIs('admin.ideas.*'), $user->hasRole('admin', 'communication')],
        ['Candidatures', 'people', route('admin.memberships.index'), request()->routeIs('admin.memberships.*'), $user->hasRole('admin', 'communication')],
        ["Lettre d'information", 'mail', route('admin.newsletter.index'), request()->routeIs('admin.newsletter.*'), $user->hasRole('admin', 'communication')],
        ['Menu du site', 'list', route('admin.menu.index'), request()->routeIs('admin.menu.*'), $user->hasRole('admin', 'communication')],
        ['Réglages', 'settings', route('admin.settings.edit'), request()->routeIs('admin.settings.*'), $user->hasRole('admin', 'communication')],
        ['Comptes', 'user', route('admin.users.index'), request()->routeIs('admin.users.*'), $user->hasRole('admin')],
    ];
    $nav2 = array_filter($nav2, fn ($item) => $item[4]);
    $frontUrl = rtrim(config('rjpamgf.front_url'), '/').'/';
    $initial = mb_strtoupper(mb_substr(trim($user->name) ?: '?', 0, 1));
@endphp
<a href="#contenu" class="skip-link">Aller au contenu</a>

<header class="site-header" data-header>
    <div class="site-header__bar">
        <button type="button" class="burger" data-toggle-sidebar aria-controls="sidebar" aria-expanded="false">
            {{ Icons::svg('menu', 22) }}<span class="sr-only">Ouvrir le menu</span>
        </button>
        <a href="{{ route('admin.dashboard') }}" class="brand">
            <img src="{{ asset('assets-admin/logo.png') }}" alt="" width="78">
            <span class="brand__text"><strong>RJPAMGF/ME</strong><small>Administration</small></span>
        </a>
        <div class="site-header__right">
            <a href="{{ $frontUrl }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm site-header__site">
                {{ Icons::svg('external', 18) }} Voir le site<span class="sr-only"> (nouvel onglet)</span>
            </a>
            <button type="button" class="icon-btn theme-toggle" data-theme-toggle title="Mode sombre" aria-label="Activer le mode sombre">
                {{ Icons::svg('moon', 18, 'icon-moon') }}{{ Icons::svg('sun', 18, 'icon-sun') }}
            </button>
            <span class="user-pill" title="{{ $user->name }} - {{ $user->roleLabel() }}">
                <span class="user-pill__avatar" aria-hidden="true">{{ $initial }}</span>
                <span class="user-pill__text"><strong>{{ $user->name }}</strong><small>{{ $user->roleLabel() }}</small></span>
            </span>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="btn btn--red btn--sm site-header__logout" title="Déconnexion">{{ Icons::svg('logout', 18) }}<span>Déconnexion</span></button>
            </form>
        </div>
    </div>
</header>

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigation de l'administration">
        <div class="sidebar__inner">
            <nav>
                @foreach ($groups as $groupTitle => $items)
                    @php $items = array_filter($items, fn ($item) => $item[4]); @endphp
                    @if ($items)
                        <p class="nav-title">{{ $groupTitle }}</p>
                        @foreach ($items as [$label, $icon, $url, $active, $allowed])
                            <a href="{{ $url }}" @class(['nav-link', 'is-active' => $active]) @if($active) aria-current="page" @endif>{{ Icons::svg($icon, 20) }}<span>{{ $label }}</span></a>
                        @endforeach
                    @endif
                @endforeach
                @if ($nav2)
                    <p class="nav-title">Gestion</p>
                    @foreach ($nav2 as [$label, $icon, $url, $active, $allowed])
                        <a href="{{ $url }}" @class(['nav-link', 'is-active' => $active]) @if($active) aria-current="page" @endif>{{ Icons::svg($icon, 20) }}<span>{{ $label }}</span></a>
                    @endforeach
                @endif
                <a href="{{ $frontUrl }}" target="_blank" rel="noopener" class="nav-link nav-site">{{ Icons::svg('external', 20) }}<span>Voir le site</span></a>
            </nav>
        </div>
    </aside>
    <div class="backdrop" data-backdrop></div>

    <div class="main">
        <section class="page-hero">
            <div class="container">
                <div class="page-hero__text">
                    @hasSection('breadcrumb')
                        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li><a href="{{ route('admin.dashboard') }}">Administration</a></li>@yield('breadcrumb')</ol></nav>
                    @endif
                    <h1>@hasSection('heading') @yield('heading') @else @yield('title', 'Administration') @endif</h1>
                    @hasSection('lead')<p class="page-hero__lead">@yield('lead')</p>@endif
                </div>
                @hasSection('actions')<div class="page-hero__actions">@yield('actions')</div>@endif
            </div>
        </section>

        <main id="contenu" class="content container" tabindex="-1">
            @if (session('status'))
                <div class="alert alert--ok" role="status" data-flash>
                    {{ Icons::svg('check', 22) }}
                    <div class="alert__body">{{ session('status') }}</div>
                    <button type="button" class="alert__close" data-flash-close>{{ Icons::svg('close', 18) }}<span class="sr-only">Fermer</span></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    {{ Icons::svg('alert', 22) }}
                    <div class="alert__body">
                        <strong>Le formulaire contient {{ $errors->count() > 1 ? $errors->count().' erreurs' : 'une erreur' }}.</strong>
                        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="site-footer">
            <div class="site-footer__inner">
                <span>&copy; {{ date('Y') }} <strong>RJPAMGF/ME</strong></span>
                <span>Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants</span>
            </div>
        </footer>
    </div>
</div>
<script src="{{ asset('assets-admin/admin.js') }}?v=10"></script>
</body>
</html>
