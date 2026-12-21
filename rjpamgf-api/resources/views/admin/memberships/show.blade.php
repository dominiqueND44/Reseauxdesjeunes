@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Candidature')
@section('heading'){{ $membership->name }}@endsection
@section('breadcrumb')<li><a href="{{ route('admin.memberships.index') }}">Candidatures</a></li><li aria-current="page">{{ $membership->name }}</li>@endsection
@section('actions')
    <span class="tag">{{ $membership->typeLabel() }}</span>
    <span class="badge {{ $membership->handled_at ? 'badge--green' : 'badge--red' }}">{{ $membership->handled_at ? 'Traitée' : 'À traiter' }}</span>
@endsection

@section('content')
<div class="card">
    <dl class="details">
        <dt>Reçue le</dt><dd>{{ $membership->created_at->format('d/m/Y à H:i') }} ({{ strtoupper($membership->lang) }})</dd>
        <dt>Souhaite devenir</dt><dd>{{ $membership->typeLabel() }}</dd>
        <dt>Nom</dt><dd>{{ $membership->name }}</dd>
        <dt>E-mail</dt><dd><a href="mailto:{{ $membership->email }}">{{ $membership->email }}</a></dd>
        <dt>Téléphone</dt><dd>{{ $membership->phone ?: '-' }}</dd>
        <dt>Région</dt><dd>{{ $membership->region_slug ? config('rjpamgf.regions.'.$membership->region_slug) : '-' }}</dd>
        @if ($membership->isPartner())
            <dt>Structure</dt><dd>{{ $membership->organization ?: '-' }}</dd>
            <dt>Type de structure</dt><dd>{{ $membership->organizationTypeLabel() ?? '-' }}</dd>
            <dt>Site internet</dt><dd>@if ($membership->website)<a href="{{ $membership->website }}" target="_blank" rel="noopener noreferrer">{{ $membership->website }}</a>@else-@endif</dd>
        @else
            <dt>Âge</dt><dd>{{ $membership->age ? $membership->age.' ans' : '-' }}</dd>
            <dt>Association</dt><dd>{{ $membership->association ?: '-' }}</dd>
        @endif
        <dt>{{ $membership->isPartner() ? 'Proposition de partenariat' : 'Motivation' }}</dt><dd class="pre">{{ $membership->motivation }}</dd>
        <dt>Consentement</dt><dd>{{ $membership->consent ? 'Accepte que ses données soient utilisées pour traiter sa demande' : 'Non' }}</dd>
    </dl>
    <div class="actions">
        <a href="mailto:{{ $membership->email }}?subject={{ rawurlencode($membership->isPartner() ? 'Votre proposition de partenariat' : 'Votre candidature au Réseau') }}" class="btn btn--red">{{ Icons::svg('mail', 20) }} Répondre par e-mail</a>
        <form method="post" action="{{ route('admin.memberships.toggle', $membership) }}">@csrf<button class="btn btn--yellow">{{ Icons::svg('check', 20) }} {{ $membership->handled_at ? 'Marquer à traiter' : 'Marquer comme traitée' }}</button></form>
        <form method="post" action="{{ route('admin.memberships.destroy', $membership) }}" data-confirm="Supprimer cette candidature ?">@csrf @method('delete')<button class="btn btn--danger">{{ Icons::svg('trash', 20) }} Supprimer</button></form>
    </div>
</div>
@endsection
