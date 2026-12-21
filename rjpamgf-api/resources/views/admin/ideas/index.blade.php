@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Idées de projet')
@section('eyebrow', 'Gestion')
@section('breadcrumb')<li aria-current="page">Idées de projet</li>@endsection
@section('lead', 'Messages reçus par le formulaire « Une idée de projet ? » du site.')
@section('actions')
    <a href="{{ route('admin.ideas.export') }}" class="btn btn--ghost btn--sm">{{ Icons::svg('download', 18) }} Exporter en CSV</a>
@endsection

@section('content')
@if ($ideas->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('inbox', 34) }}</span>
        <p>Aucun message pour le moment. Les idées envoyées depuis le site apparaîtront ici.</p>
        <a href="{{ rtrim(config('rjpamgf.front_url'), '/') }}/" target="_blank" rel="noopener" class="btn btn--ghost">{{ Icons::svg('external', 20) }} Voir le site</a>
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Date</th><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Message</th><th scope="col">Statut</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($ideas as $idea)
                    <tr>
                        <td>{{ $idea->created_at->format('d/m/Y H:i') }}</td>
                        <td><a class="strong" href="{{ route('admin.ideas.show', $idea) }}">{{ $idea->name }}</a></td>
                        <td><a href="mailto:{{ $idea->email }}">{{ $idea->email }}</a></td>
                        <td>{{ \Illuminate\Support\Str::limit($idea->message, 70) }}</td>
                        <td><span class="badge {{ $idea->handled_at ? 'badge--green' : 'badge--red' }}">{{ $idea->handled_at ? 'Traitée' : 'À traiter' }}</span></td>
                        <td class="w-actions"><span class="icon-actions"><a href="{{ route('admin.ideas.show', $idea) }}" class="icon-btn" title="Lire" aria-label="Lire le message de {{ $idea->name }}">{{ Icons::svg('eye', 18) }}</a></span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $ideas->links() }}
@endif
@endsection
