@extends('admin.layout')
@use('App\Support\Icons')
@php
    $editFr = auth()->user()->canEditFrench();
    $listUrl = route('admin.pages.index');
    $title = $page->exists ? ($page->tr('title', 'fr') ?? $page->slug) : 'Nouvelle page';
    $front = rtrim(config('rjpamgf.front_url'), '/');
@endphp
@section('title', $page->exists ? 'Réglages de la page' : 'Créer une page')
@section('heading'){{ $title }}@endsection
@section('breadcrumb')<li><a href="{{ $listUrl }}">Pages du site</a></li><li aria-current="page">{{ $page->exists ? 'Bandeau et réglages' : 'Nouvelle page' }}</li>@endsection
@section('lead', 'Bandeau (titre, surtitre, texte, image) et référencement. Le contenu de la page se compose de blocs.')
@section('actions')
    @if ($page->exists)
        <a href="{{ route('admin.blocks.index', $page->slug) }}" class="btn btn--ghost btn--sm">{{ Icons::svg('layers', 18) }} Blocs de la page</a>
        <a href="{{ $front }}{{ $page->path !== '' ? '/'.$page->path : '/' }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">{{ Icons::svg('external', 18) }} Voir sur le site</a>
    @endif
@endsection

@section('content')
@if ($page->system)
    <div class="alert alert--info">{{ Icons::svg('info', 22) }}<div class="alert__body">Page prévue par le site : son adresse est fixe et elle ne peut pas être supprimée.</div></div>
@endif
@unless ($editFr)
    <div class="alert alert--info">{{ Icons::svg('globe', 22) }}<div class="alert__body">Profil traducteur : les textes français sont en lecture seule, vous pouvez modifier la version anglaise.</div></div>
@endunless

<form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data" class="card form-card" data-dirty-watch>
    @csrf
    @if ($page->exists) @method('put') @endif
    <div class="form-grid">
        @foreach ($fields as $field)
            @include('admin.fields.field', ['field' => $field, 'path' => '', 'value' => $values[$field['name']] ?? null, 'editFr' => $editFr])
        @endforeach
    </div>
    @include('admin.fields.savebar', ['submit' => $page->exists ? 'Enregistrer' : 'Créer la page', 'cancel' => $listUrl])
</form>
@endsection
