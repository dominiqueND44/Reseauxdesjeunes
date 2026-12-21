@extends('admin.layout')
@use('App\Support\Icons')
@use('App\Support\Lang')
@php
    $me = auth()->user();
    $editFr = $me->canEditFrench();
    $action = $item->exists ? route('admin.resource.update', [$config['key'], $item->id]) : route('admin.resource.store', $config['key']);
    $publicPath = isset($config['public_path'], $item->slug) && $item->exists ? str_replace('{slug}', $item->slug, $config['public_path']) : null;
    $publicUrl = $publicPath ? rtrim(config('rjpamgf.front_url'), '/').'/'.$publicPath : null;
    $listUrl = route('admin.resource.index', $config['key']);
    $current = $item->exists ? Lang::pick($item->getAttribute($config['title_field']), 'fr') : null;
@endphp
@section('title', ($item->exists ? 'Modifier ' : 'Ajouter ') . $config['singular'])
@section('eyebrow', $config['label'])
@section('breadcrumb')<li><a href="{{ $listUrl }}">{{ $config['label'] }}</a></li><li aria-current="page">{{ $item->exists ? 'Modifier' : 'Ajouter' }}</li>@endsection
@if ($current)
    @section('lead', \Illuminate\Support\Str::limit($current, 140))
@endif
@section('actions')
    @if ($publicUrl)
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">{{ Icons::svg('eye', 18) }} Voir sur le site<span class="sr-only"> (nouvel onglet)</span></a>
    @endif
@endsection

@section('content')
@unless ($editFr)
    <div class="alert alert--info">{{ Icons::svg('globe', 22) }}<div class="alert__body">Profil traducteur : les textes français sont en lecture seule, vous pouvez modifier la version anglaise.</div></div>
@endunless
@if ($config['key'] === 'news' && !$me->canPublish())
    <div class="alert alert--info">{{ Icons::svg('info', 22) }}<div class="alert__body">Votre actualité sera publiée après validation par le responsable communication.</div></div>
@endif

<form method="post" action="{{ $action }}" enctype="multipart/form-data" class="card form-card" data-dirty-watch>
    @csrf
    @if ($item->exists) @method('put') @endif
    <div class="form-grid">
        @foreach ($config['fields'] as $field)
            @if ($config['key'] === 'news' && $field['name'] === 'region_id' && $me->hasRole('point_focal'))
                @continue
            @endif
            @include('admin.fields.field', ['field' => $field, 'path' => '', 'value' => $values[$field['name']] ?? null, 'editFr' => $editFr])
        @endforeach
    </div>
    @include('admin.fields.savebar', ['submit' => 'Enregistrer', 'cancel' => $listUrl, 'publicUrl' => $publicUrl])
</form>
@endsection
