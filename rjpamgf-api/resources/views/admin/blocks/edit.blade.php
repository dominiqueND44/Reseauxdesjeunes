@extends('admin.layout')
@use('App\Support\Icons')
@php
    $editFr = auth()->user()->canEditFrench();
    $pageUrl = route('admin.blocks.index', $block->page->slug);
    $pageTitle = $block->page->tr('title', 'fr') ?? $block->page->slug;
    $frontPath = (string) $block->page->path;
    $auto = ['latest_news' => 'news', 'domains' => 'domains', 'featured_projects' => 'projects', 'map' => 'regions', 'social_feed' => 'social_posts', 'partners' => 'partners'];
@endphp
@section('title', $block->typeLabel())
@section('breadcrumb')<li><a href="{{ $pageUrl }}">{{ $pageTitle }}</a></li><li aria-current="page">{{ $block->typeLabel() }}</li>@endsection
@section('lead', 'Les modifications sont en ligne dès l\'enregistrement. La version précédente est conservée.')
@section('actions')
    <a href="{{ rtrim(config('rjpamgf.front_url'), '/') }}{{ $frontPath !== '' ? '/'.$frontPath : '/' }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">{{ Icons::svg('external', 18) }} Voir la page</a>
@endsection

@section('content')
@if (isset($auto[$block->type]))
    @php $link = $auto[$block->type]; @endphp
    <div class="alert alert--info">
        {{ Icons::svg('info', 22) }}
        <div class="alert__body">
            Ce bloc affiche automatiquement les contenus correspondants. Ici, vous modifiez seulement ses titres.
            @if (auth()->user()->hasRole(...config("admin_resources.$link.roles")))
                <a href="{{ route('admin.resource.index', $link) }}">Gérer les {{ mb_strtolower(config("admin_resources.$link.label")) }}</a>.
            @endif
        </div>
    </div>
@endif
@unless ($editFr)
    <div class="alert alert--info">{{ Icons::svg('globe', 22) }}<div class="alert__body">Profil traducteur : les textes français sont en lecture seule, vous pouvez modifier la version anglaise.</div></div>
@endunless

<div class="grid-main">
    <form method="post" action="{{ route('admin.blocks.update', $block) }}" enctype="multipart/form-data" class="card form-card" data-dirty-watch>
        @csrf @method('put')
        @php
            $contentFields = array_filter($fields, fn ($f) => ($f['section'] ?? null) !== 'background');
            $backgroundFields = array_filter($fields, fn ($f) => ($f['section'] ?? null) === 'background');
        @endphp
        <div class="form-grid">
            @foreach ($contentFields as $field)
                @include('admin.fields.field', ['field' => $field, 'path' => 'data', 'value' => $block->data[$field['name']] ?? null, 'editFr' => $editFr, 'heroPreview' => $block->type === 'hero'])
            @endforeach
            @if ($backgroundFields)
                {{-- Champs à plat dans data (pas de sous-groupe) : seule la présentation est regroupée --}}
                <fieldset class="group">
                    <legend class="group__title">Arrière-plan</legend>
                    <div class="group__body form-grid">
                        <p class="help form-grid__full">Photo affichée en transparence derrière toute la section. Sans photo, la section garde son fond habituel.</p>
                        @foreach ($backgroundFields as $field)
                            @include('admin.fields.field', ['field' => $field, 'path' => 'data', 'value' => $block->data[$field['name']] ?? null, 'editFr' => $editFr])
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>
        @include('admin.fields.savebar', ['submit' => 'Enregistrer et publier', 'cancel' => $pageUrl])
    </form>

    <aside class="card aside-sticky" aria-labelledby="revisions-title">
        <h2 class="card__title" id="revisions-title">{{ Icons::svg('history', 24) }} Versions précédentes</h2>
        <p class="muted small">Chaque enregistrement conserve la version d'avant. Vous pouvez la restaurer à tout moment.</p>
        @if ($revisions->isEmpty())
            <p class="muted">Aucune version précédente.</p>
        @else
            <ul class="revisions">
                @foreach ($revisions as $rev)
                    <li>
                        <form method="post" action="{{ route('admin.blocks.restore', [$block, $rev]) }}" data-confirm="Restaurer cette version ? La version actuelle sera elle aussi conservée.">
                            @csrf
                            <span><strong>{{ $rev->created_at->format('d/m/Y H:i') }}</strong><small>{{ $rev->user?->name ?? 'Inconnu' }}</small></span>
                            <button class="btn btn--ghost btn--xs">{{ Icons::svg('history', 16) }} Restaurer</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </aside>
</div>
@endsection
