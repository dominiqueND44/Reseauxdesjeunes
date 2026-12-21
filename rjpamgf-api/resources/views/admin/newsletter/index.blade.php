@extends('admin.layout')
@use('App\Support\Icons')
@section('title', "Lettre d'information")
@section('eyebrow', 'Gestion')
@section('breadcrumb')<li aria-current="page">Lettre d'information</li>@endsection
@section('lead'){{ $active }} inscrit{{ $active > 1 ? 's' : '' }} actif{{ $active > 1 ? 's' : '' }}.@endsection
@section('actions')
    <a href="{{ route('admin.newsletter.export') }}" class="btn btn--ghost btn--sm">{{ Icons::svg('download', 18) }} Exporter en CSV</a>
@endsection

@section('content')
<div class="toolbar">
    <form method="get" class="toolbar__filters" role="search">
        <div class="search-pill">
            {{ Icons::svg('search', 20) }}
            <label for="q" class="sr-only">Rechercher une adresse</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Rechercher une adresse">
        </div>
        <button class="btn btn--ghost btn--sm">{{ Icons::svg('search', 18) }} Rechercher</button>
        @if (request()->filled('q'))
            <a href="{{ route('admin.newsletter.index') }}" class="btn btn--ghost btn--sm">{{ Icons::svg('close', 18) }} Effacer</a>
        @endif
    </form>
</div>

@if ($subscribers->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg(request()->filled('q') ? 'search' : 'mail', 34) }}</span>
        <p>{{ request()->filled('q') ? 'Aucune adresse ne correspond à cette recherche.' : 'Aucun inscrit pour le moment.' }}</p>
        @if (request()->filled('q'))<a href="{{ route('admin.newsletter.index') }}" class="btn btn--ghost">Voir tous les inscrits</a>@endif
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">E-mail</th><th scope="col">Langue</th><th scope="col">Inscription</th><th scope="col">Statut</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($subscribers as $s)
                    <tr>
                        <td class="strong">{{ $s->email }}</td>
                        <td>{{ strtoupper($s->lang) }}</td>
                        <td>{{ $s->created_at->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $s->unsubscribed_at ? 'badge--grey' : 'badge--green' }}">{{ $s->unsubscribed_at ? 'Désinscrit' : 'Actif' }}</span></td>
                        <td class="w-actions">
                            @unless ($s->unsubscribed_at)
                                <span class="icon-actions">
                                    <form method="post" action="{{ route('admin.newsletter.unsubscribe', $s) }}" data-confirm="Désinscrire {{ $s->email }} ?">@csrf<button class="icon-btn icon-btn--danger" title="Désinscrire" aria-label="Désinscrire {{ $s->email }}">{{ Icons::svg('exit', 18) }}</button></form>
                                </span>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $subscribers->links() }}
@endif
@endsection
