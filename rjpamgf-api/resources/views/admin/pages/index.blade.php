@extends('admin.layout')
@use('App\Support\Icons')
@php
    $canManage = auth()->user()->hasRole('admin', 'communication');
    $front = rtrim(config('rjpamgf.front_url'), '/');
@endphp
@section('title', 'Pages du site')
@section('breadcrumb')<li aria-current="page">Pages du site</li>@endsection
@section('lead', "Chaque page a un bandeau (titre, texte, image) et des blocs de contenu. Les pages prévues par le site ne peuvent pas être supprimées, mais peuvent être masquées.")
@section('actions')
    @if ($canManage)
        <a href="{{ route('admin.pages.create') }}" class="btn btn--red">{{ Icons::svg('plus', 20) }} Créer une page</a>
    @endif
@endsection

@section('content')
<div class="toolbar">
    <form method="get" class="toolbar__filters" role="search">
        <div class="search-pill">
            {{ Icons::svg('search', 20) }}
            <label for="q" class="sr-only">Rechercher une page</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Titre ou adresse...">
        </div>
        <button class="btn btn--ghost btn--sm">{{ Icons::svg('search', 18) }} Rechercher</button>
        @if (request()->filled('q'))<a href="{{ route('admin.pages.index') }}" class="btn btn--ghost btn--sm">{{ Icons::svg('close', 18) }} Effacer</a>@endif
    </form>
</div>

@if ($pages->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('book', 34) }}</span>
        <p>Aucune page ne correspond.</p>
    </div>
@else
    <p class="count-line">{{ $pages->count() }} page{{ $pages->count() > 1 ? 's' : '' }}</p>
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Page</th><th scope="col">Adresse</th><th scope="col">Blocs</th><th scope="col">En ligne</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($pages as $p)
                    @php $title = $p->tr('title', 'fr') ?? $p->slug; @endphp
                    <tr>
                        <td>
                            <span class="cell-title">
                                <a class="strong" href="{{ route('admin.blocks.index', $p->slug) }}">{{ $title }}</a>
                                @if ($p->system)<span class="badge badge--grey" title="Prévue par le site : non supprimable">Système</span>@endif
                            </span>
                        </td>
                        <td><code>/{{ $p->path }}</code></td>
                        <td>{{ $p->blocks_count }}</td>
                        <td><span class="badge {{ $p->visible ? 'badge--green' : 'badge--grey' }}">{{ $p->visible ? 'Oui' : 'Masquée' }}</span></td>
                        <td class="w-actions">
                            <span class="icon-actions">
                                <a href="{{ $front }}{{ $p->path !== '' ? '/'.$p->path : '/' }}" target="_blank" rel="noopener" class="icon-btn" title="Voir sur le site" aria-label="Voir {{ $title }} sur le site">{{ Icons::svg('external', 18) }}</a>
                                <a href="{{ route('admin.blocks.index', $p->slug) }}" class="icon-btn" title="Blocs de la page" aria-label="Blocs de {{ $title }}">{{ Icons::svg('layers', 18) }}</a>
                                <a href="{{ route('admin.pages.edit', $p) }}" class="icon-btn icon-btn--red" title="Bandeau et réglages" aria-label="Réglages de {{ $title }}">{{ Icons::svg('edit', 18) }}</a>
                                @if ($canManage)
                                    <form method="post" action="{{ route('admin.pages.toggle', $p) }}">@csrf<button class="icon-btn" title="{{ $p->visible ? 'Masquer' : 'Remettre en ligne' }}" aria-label="{{ $p->visible ? 'Masquer' : 'Remettre en ligne' }} {{ $title }}">{{ Icons::svg($p->visible ? 'eye-off' : 'eye', 18) }}</button></form>
                                    @unless ($p->system)
                                        <form method="post" action="{{ route('admin.pages.destroy', $p) }}" data-confirm="Supprimer définitivement la page « {{ $title }} » et tous ses blocs ?">@csrf @method('delete')<button class="icon-btn icon-btn--danger" title="Supprimer" aria-label="Supprimer {{ $title }}">{{ Icons::svg('trash', 18) }}</button></form>
                                    @endunless
                                @endif
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
