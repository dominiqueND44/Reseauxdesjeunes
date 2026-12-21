@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Idée de projet')
@section('eyebrow', 'Idées de projet')
@section('heading'){{ $idea->name }}@endsection
@section('breadcrumb')<li><a href="{{ route('admin.ideas.index') }}">Idées de projet</a></li><li aria-current="page">{{ $idea->name }}</li>@endsection
@section('actions')
    <span class="badge {{ $idea->handled_at ? 'badge--green' : 'badge--red' }}">{{ $idea->handled_at ? 'Traitée' : 'À traiter' }}</span>
@endsection

@section('content')
<div class="card">
    <dl class="details">
        <dt>Reçu le</dt><dd>{{ $idea->created_at->format('d/m/Y à H:i') }} ({{ strtoupper($idea->lang) }})</dd>
        <dt>Nom</dt><dd>{{ $idea->name }}</dd>
        <dt>E-mail</dt><dd><a href="mailto:{{ $idea->email }}">{{ $idea->email }}</a></dd>
        <dt>Téléphone</dt><dd>{{ $idea->phone ?: '-' }}</dd>
        <dt>Message</dt><dd class="pre">{{ $idea->message }}</dd>
    </dl>
    <div class="actions">
        <a href="mailto:{{ $idea->email }}?subject={{ rawurlencode('Votre idée de projet') }}" class="btn btn--red">{{ Icons::svg('mail', 20) }} Répondre par e-mail</a>
        <form method="post" action="{{ route('admin.ideas.toggle', $idea) }}">@csrf<button class="btn btn--yellow">{{ Icons::svg('check', 20) }} {{ $idea->handled_at ? 'Marquer à traiter' : 'Marquer comme traitée' }}</button></form>
        <form method="post" action="{{ route('admin.ideas.destroy', $idea) }}" data-confirm="Supprimer ce message ?">@csrf @method('delete')<button class="btn btn--danger">{{ Icons::svg('trash', 20) }} Supprimer</button></form>
    </div>
</div>
@endsection
