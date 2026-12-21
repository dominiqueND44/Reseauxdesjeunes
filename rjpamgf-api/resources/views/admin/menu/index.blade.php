@extends('admin.layout')
@use('App\Support\Icons')
@section('title', 'Menu du site')
@section('eyebrow', 'Gestion')
@section('breadcrumb')<li aria-current="page">Menu du site</li>@endsection
@section('lead', "Deux niveaux au maximum. Le lien est l'adresse de la page sans /en (exemple : nos-actions/domaines). Vide = accueil.")
@section('actions')
    <a href="#ajout" class="btn btn--red">{{ Icons::svg('plus', 20) }} Ajouter une entrée</a>
@endsection

@section('content')
@if ($items->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('list', 34) }}</span>
        <p>Le menu est vide. Ajoutez une première entrée avec le formulaire ci-dessous.</p>
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table table--menu">
                <thead><tr><th class="w-order" scope="col">Ordre</th><th scope="col">Libellé FR</th><th scope="col">Libellé EN</th><th scope="col">Lien</th><th scope="col">Visible</th><th class="w-actions" scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    @include('admin.menu.row', ['item' => $item, 'first' => $loop->first, 'last' => $loop->last, 'child' => false])
                    @foreach ($item->children as $child)
                        @include('admin.menu.row', ['item' => $child, 'first' => $loop->first, 'last' => $loop->last, 'child' => true])
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<form method="post" action="{{ route('admin.menu.store') }}" class="card form-card" id="ajout">
    @csrf
    <h2 class="card__title">{{ Icons::svg('plus', 24) }} Ajouter une entrée</h2>
    <div class="grid-4">
        <div class="field">
            <label class="field__label" for="m-fr"><span class="lang-tag lang-tag--fr">FR</span> Libellé<span class="req" aria-hidden="true">*</span></label>
            <input id="m-fr" name="label[fr]" value="{{ old('label.fr') }}" required>
        </div>
        <div class="field">
            <label class="field__label" for="m-en"><span class="lang-tag lang-tag--en">EN</span> Libellé</label>
            <input id="m-en" name="label[en]" value="{{ old('label.en') }}">
        </div>
        <div class="field">
            <label class="field__label" for="m-path">Lien</label>
            <div class="input-prefix"><span class="input-prefix__text" aria-hidden="true">/</span><input id="m-path" name="path" value="{{ old('path') }}" placeholder="ressources/documents" spellcheck="false"></div>
        </div>
        <div class="field">
            <label class="field__label" for="m-parent">Placer sous</label>
            <select id="m-parent" name="parent_id"><option value="">Premier niveau</option>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->tr('label', 'fr') }}</option>@endforeach</select>
        </div>
    </div>
    <input type="hidden" name="visible" value="1">
    <button class="btn btn--red">{{ Icons::svg('plus', 20) }} Ajouter</button>
</form>
@endsection
