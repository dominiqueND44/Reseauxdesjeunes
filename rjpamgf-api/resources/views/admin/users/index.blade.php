@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Comptes')
@section('eyebrow', 'Gestion')
@section('breadcrumb')<li aria-current="page">Comptes</li>@endsection
@section('lead', 'Profils du cahier des charges : administrateur, responsable communication, rédacteur, point focal régional, traducteur.')
@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn--red">{{ Icons::svg('plus', 20) }} Créer un compte</a>
@endsection

@section('content')
@if ($users->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('user', 34) }}</span>
        <p>Aucun compte pour le moment.</p>
        <a href="{{ route('admin.users.create') }}" class="btn btn--red">{{ Icons::svg('plus', 20) }} Créer un compte</a>
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Profil</th><th scope="col">Région</th><th scope="col">Actif</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td><a class="strong" href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a></td>
                        <td>{{ $u->email }}</td>
                        <td><span class="tag">{{ $u->roleLabel() }}</span></td>
                        <td>{{ $u->region_slug ? config('rjpamgf.regions.'.$u->region_slug) : '-' }}</td>
                        <td><span class="badge {{ $u->active ? 'badge--green' : 'badge--grey' }}">{{ $u->active ? 'Oui' : 'Non' }}</span></td>
                        <td class="w-actions">
                            <span class="icon-actions">
                                <a href="{{ route('admin.users.edit', $u) }}" class="icon-btn" title="Modifier" aria-label="Modifier le compte de {{ $u->name }}">{{ Icons::svg('edit', 18) }}</a>
                                @unless ($u->is(auth()->user()))
                                    <form method="post" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Supprimer le compte de {{ $u->name }} ?">@csrf @method('delete')<button class="icon-btn icon-btn--danger" title="Supprimer" aria-label="Supprimer le compte de {{ $u->name }}">{{ Icons::svg('trash', 18) }}</button></form>
                                @endunless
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
