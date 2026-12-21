@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Inscriptions : partenaires, membres, bénévoles')
@section('breadcrumb')<li aria-current="page">Candidatures</li>@endsection
@section('lead', 'Demandes reçues par le formulaire « S'engager » du site.')
@section('actions')
    <a href="{{ route('admin.memberships.export') }}" class="btn btn--ghost btn--sm">{{ Icons::svg('download', 18) }} Exporter en CSV</a>
@endsection

@section('content')
<div class="toolbar">
    <form method="get" class="toolbar__filters">
        <label for="type" class="sr-only">Type</label>
        <select id="type" name="type" data-autosubmit>
            <option value="">Tous les profils</option>
            @foreach (config('rjpamgf.membership_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach
        </select>
    </form>
</div>

@if ($memberships->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('people', 34) }}</span>
        <p>Aucune candidature pour le moment.</p>
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Nom</th><th scope="col">Région</th><th scope="col">E-mail</th><th scope="col">Statut</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($memberships as $m)
                    <tr>
                        <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td><span @class(['tag', 'tag--accent' => $m->isPartner()])>{{ $m->typeLabel() }}</span></td>
                        <td><a class="strong" href="{{ route('admin.memberships.show', $m) }}">{{ $m->name }}</a>@if ($m->organization)<br><small class="muted">{{ $m->organization }}</small>@endif</td>
                        <td>{{ $m->region_slug ? config('rjpamgf.regions.'.$m->region_slug) : '-' }}</td>
                        <td><a href="mailto:{{ $m->email }}">{{ $m->email }}</a></td>
                        <td><span class="badge {{ $m->handled_at ? 'badge--green' : 'badge--red' }}">{{ $m->handled_at ? 'Traitée' : 'À traiter' }}</span></td>
                        <td class="w-actions"><span class="icon-actions"><a href="{{ route('admin.memberships.show', $m) }}" class="icon-btn" title="Lire" aria-label="Lire la candidature de {{ $m->name }}">{{ Icons::svg('eye', 18) }}</a></span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $memberships->links() }}
@endif
@endsection
