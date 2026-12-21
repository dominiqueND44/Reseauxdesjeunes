@extends('admin.layout')
@use('App\Support\Fields')
@use('App\Support\Icons')
@use('App\Support\Lang')
@php
    $me = auth()->user();
    $canDelete = $config['deletable'] && !$me->hasRole('traducteur');
    $canCreate = $config['creatable'] && !$me->hasRole('traducteur');
    $filtered = request()->filled('q') || request()->filled('statut');
    $statusTones = ['published' => 'green', 'pending' => 'yellow', 'draft' => 'grey'];
    // Liste classée par groupe ou en arbre : les flèches agissent entre voisins du même groupe
    $scopedOrder = !empty($config['tree']) || !empty($config['sort_scope']);
@endphp
@section('title', $config['label'])
@section('eyebrow', 'Contenus')
@section('breadcrumb')<li aria-current="page">{{ $config['label'] }}</li>@endsection
@if ($config['key'] === 'news' && $me->hasRole('point_focal'))
    @section('lead', 'Vous voyez les actualités de votre région. Elles sont publiées après validation.')
@elseif (!empty($config['lead']))
    @section('lead', $config['lead'])
@endif
@section('actions')
    @if ($canCreate)
        <a href="{{ route('admin.resource.create', $config['key']) }}" class="btn btn--red">{{ Icons::svg('plus', 20) }} Ajouter {{ $config['singular'] }}</a>
    @endif
@endsection

@section('content')
<div class="toolbar">
    <form method="get" class="toolbar__filters" role="search">
        <div class="search-pill">
            {{ Icons::svg('search', 20) }}
            <label for="q" class="sr-only">Rechercher dans {{ mb_strtolower($config['label']) }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Rechercher...">
        </div>
        @if ($config['key'] === 'news')
            <label for="statut" class="sr-only">Statut</label>
            <select id="statut" name="statut" data-autosubmit>
                <option value="">Tous les statuts</option>
                @foreach (config('rjpamgf.news_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('statut') === $k)>{{ $l }}</option>@endforeach
            </select>
        @endif
        <button class="btn btn--ghost btn--sm">{{ Icons::svg('search', 18) }} Filtrer</button>
        @if ($filtered)
            <a href="{{ route('admin.resource.index', $config['key']) }}" class="btn btn--ghost btn--sm">{{ Icons::svg('close', 18) }} Effacer</a>
        @endif
    </form>
</div>

@if ($items->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg($filtered ? 'search' : ($config['icon'] ?? 'folder'), 34) }}</span>
        <p>{{ $filtered ? 'Aucun résultat pour cette recherche.' : 'Aucun élément pour le moment.' }}</p>
        @if ($filtered)
            <a href="{{ route('admin.resource.index', $config['key']) }}" class="btn btn--ghost">Voir tous les éléments</a>
        @elseif ($canCreate)
            <a href="{{ route('admin.resource.create', $config['key']) }}" class="btn btn--red">{{ Icons::svg('plus', 20) }} Ajouter {{ $config['singular'] }}</a>
        @endif
    </div>
@else
    <p class="count-line">{{ $items->total() }} élément{{ $items->total() > 1 ? 's' : '' }}</p>
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @if ($config['sortable'])<th class="w-order" scope="col">Ordre</th>@endif
                        @foreach ($config['columns'] as $col)<th scope="col">{{ $col['label'] }}</th>@endforeach
                        <th class="w-actions" scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($items as $item)
                    @php $editUrl = route('admin.resource.edit', [$config['key'], $item->id]); @endphp
                    <tr>
                        @if ($config['sortable'])
                            <td class="w-order">
                                <span class="icon-actions">
                                    <form method="post" action="{{ route('admin.resource.move', [$config['key'], $item->id, 'up']) }}">@csrf<button class="icon-btn icon-btn--sm" title="Monter" aria-label="Monter" @disabled(!$scopedOrder && $items->onFirstPage() && $loop->first)>{{ Icons::svg('up', 16) }}</button></form>
                                    <form method="post" action="{{ route('admin.resource.move', [$config['key'], $item->id, 'down']) }}">@csrf<button class="icon-btn icon-btn--sm" title="Descendre" aria-label="Descendre" @disabled(!$scopedOrder && !$items->hasMorePages() && $loop->last)>{{ Icons::svg('down', 16) }}</button></form>
                                </span>
                            </td>
                        @endif
                        @foreach ($config['columns'] as $col)
                            @php $v = data_get($item, $col['field']); @endphp
                            <td>
                                @switch($col['type'])
                                    @case('trans')
                                        <span class="cell-title" @if ($loop->first && $item->tree_depth) style="padding-left: {{ $item->tree_depth * 1.6 }}rem" @endif>
                                            @if ($loop->first && $item->tree_depth)<span class="tree-branch" aria-hidden="true">└</span><span class="sr-only">Sous-niveau :</span>@endif
                                            <a href="{{ $editUrl }}" class="strong">{{ \Illuminate\Support\Str::limit(Lang::pick($v, 'fr') ?? '(sans titre)', 80) }}</a>
                                            @if (is_array($v) && trim($v['en'] ?? '') === '')<span class="badge badge--grey" title="Version anglaise manquante">EN à traduire</span>@endif
                                        </span>
                                        @break
                                    @case('trans_text') {{ \Illuminate\Support\Str::limit(Lang::pick($v, 'fr') ?? '-', 60) }} @break
                                    @case('date') {{ $v?->format('d/m/Y') }} @break
                                    @case('bool') <span class="badge {{ $v ? 'badge--green' : 'badge--grey' }}">{{ $v ? 'Oui' : 'Non' }}</span> @break
                                    @case('image') @if ($u = \App\Support\Media::url($v))<img src="{{ $u }}" alt="" class="thumb">@else<span class="muted">-</span>@endif @break
                                    @case('select') {{ Fields::options($col)[$v] ?? $v }} @break
                                    @case('status')
                                        <span class="badge badge--{{ $statusTones[$v] ?? 'grey' }}">{{ config('rjpamgf.news_statuses.'.$v, $v) }}</span>
                                        @if ($v === 'published' && $item->date?->isFuture())<span class="badge badge--black">Programmée</span>@endif
                                        @break
                                    @default
                                        @php $shown = ($v === null || $v === '') ? '-' : $v; @endphp
                                        @if ($loop->first)<a href="{{ $editUrl }}" class="strong">{{ $shown }}</a>@else{{ $shown }}@endif
                                @endswitch
                            </td>
                        @endforeach
                        <td class="w-actions">
                            <span class="icon-actions">
                                <a href="{{ $editUrl }}" class="icon-btn" title="Modifier" aria-label="Modifier">{{ Icons::svg('edit', 18) }}</a>
                                @if ($canDelete)
                                    <form method="post" action="{{ route('admin.resource.destroy', [$config['key'], $item->id]) }}" data-confirm="Supprimer définitivement cet élément ?">@csrf @method('delete')<button class="icon-btn icon-btn--danger" title="Supprimer" aria-label="Supprimer">{{ Icons::svg('trash', 18) }}</button></form>
                                @endif
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links() }}
@endif
@endsection
