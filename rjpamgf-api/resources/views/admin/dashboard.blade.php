@extends('admin.layout')
@use('App\Support\Icons')
@php
    $me = auth()->user();
    $firstName = \Illuminate\Support\Str::of($me->name)->trim()->explode(' ')->first();
    $tiles = [];
    if ($me->hasRole(...config('admin_resources.news.roles'))) {
        $tiles[] = ['Rédiger une actualité', 'Article, communiqué, portrait', 'news', 'red', route('admin.resource.create', 'news')];
    }
    if ($me->hasRole('admin', 'communication', 'traducteur')) {
        $tiles[] = ["Modifier la page d'accueil", 'Bannière, chiffres, blocs', 'home', 'yellow', route('admin.blocks.index', 'accueil')];
    }
    if ($me->hasRole(...config('admin_resources.projects.roles'))) {
        $tiles[] = ['Ajouter un projet', 'Projets et bailleurs', 'folder', 'green', route('admin.resource.create', 'projects')];
        $tiles[] = ["Domaines d'intervention", 'Thèmes et icônes', 'layers', 'yellow', route('admin.resource.index', 'domains')];
    }
    if ($me->hasRole(...config('admin_resources.regions.roles'))) {
        $tiles[] = ['Régions et points focaux', 'Les 14 régions de la carte', 'map', 'green', route('admin.resource.index', 'regions')];
    }
    if ($me->hasRole('admin', 'communication')) {
        $tiles[] = ['Idées de projet', 'Messages reçus du site', 'inbox', 'red', route('admin.ideas.index')];
        $tiles[] = ['Réglages du site', 'Coordonnées, réseaux sociaux', 'settings', 'green', route('admin.settings.edit')];
    }
@endphp
@section('title', 'Tableau de bord')
@section('eyebrow', 'Tableau de bord')
@section('heading')Bonjour {{ $firstName }}@endsection
@section('lead', 'Toute modification enregistrée ici apparaît immédiatement sur le site.')
@section('actions')
    @if ($me->hasRole(...config('admin_resources.news.roles')))
        <a class="btn btn--red" href="{{ route('admin.resource.create', 'news') }}">{{ Icons::svg('plus', 20) }} Rédiger une actualité</a>
    @endif
@endsection

@section('content')
<section class="figures" aria-labelledby="figures-title">
    <h2 class="sr-only" id="figures-title">Chiffres clés</h2>
    <div class="figures__grid">
        @foreach ($stats as $s)
            <div class="figure"><strong>{{ $s['value'] }}</strong><span>{{ $s['label'] }}</span></div>
        @endforeach
    </div>
</section>

<div class="grid-2">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('history', 24) }} En attente de validation</h2>
        @if ($pending->isEmpty())
            <p class="muted">Aucune actualité en attente. Tout est à jour.</p>
        @else
            <ul class="dash-list">
                @foreach ($pending as $n)
                    <li>
                        <span><a href="{{ route('admin.resource.edit', ['news', $n->id]) }}">{{ $n->tr('title', 'fr') }}</a><small>{{ $n->date->format('d/m/Y') }}{{ $n->region ? ' - '.$n->region->name : '' }}</small></span>
                        <span class="badge badge--yellow">En relecture</span>
                    </li>
                @endforeach
            </ul>
            <p class="card__foot"><a class="btn btn--ghost btn--sm" href="{{ route('admin.resource.index', ['news', 'statut' => 'pending']) }}">Tout voir {{ Icons::svg('arrow', 18) }}</a></p>
        @endif
    </section>

    @if ($me->hasRole('admin', 'communication'))
        <section class="card">
            <h2 class="card__title">{{ Icons::svg('inbox', 24) }} Dernières idées de projet</h2>
            @if ($ideas->isEmpty())
                <p class="muted">Aucun message pour le moment.</p>
            @else
                <ul class="dash-list">
                    @foreach ($ideas as $i)
                        <li>
                            <span><a href="{{ route('admin.ideas.show', $i) }}">{{ $i->name }}</a><small>{{ $i->created_at->format('d/m/Y') }}</small></span>
                            <span class="badge {{ $i->handled_at ? 'badge--green' : 'badge--red' }}">{{ $i->handled_at ? 'Traitée' : 'À traiter' }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="card__foot"><a class="btn btn--ghost btn--sm" href="{{ route('admin.ideas.index') }}">Tous les messages {{ Icons::svg('arrow', 18) }}</a></p>
            @endif
        </section>
    @endif
</div>

@if ($me->hasRole('admin', 'communication'))
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('people', 24) }} Dernières candidatures membres / bénévoles</h2>
        @if ($memberships->isEmpty())
            <p class="muted">Aucune candidature pour le moment.</p>
        @else
            <ul class="dash-list">
                @foreach ($memberships as $m)
                    <li>
                        <span><a href="{{ route('admin.memberships.show', $m) }}">{{ $m->name }}</a><small>{{ $m->typeLabel() }} - {{ $m->created_at->format('d/m/Y') }}</small></span>
                        <span class="badge {{ $m->handled_at ? 'badge--green' : 'badge--red' }}">{{ $m->handled_at ? 'Traitée' : 'À traiter' }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="card__foot"><a class="btn btn--ghost btn--sm" href="{{ route('admin.memberships.index') }}">Toutes les candidatures {{ Icons::svg('arrow', 18) }}</a></p>
        @endif
    </section>
@endif

@if ($tiles)
    <h2 class="section-title">Raccourcis</h2>
    <div class="tiles">
        @foreach ($tiles as [$label, $text, $icon, $tone, $url])
            <a href="{{ $url }}" class="tile tile--{{ $tone }}">
                <span class="tile__icon">{{ Icons::svg($icon, 26) }}</span>
                <span class="tile__title">{{ $label }}</span>
                <span class="tile__text">{{ $text }}</span>
                {{ Icons::svg('arrow', 22, 'tile__arrow') }}
            </a>
        @endforeach
    </div>
@endif
@endsection
