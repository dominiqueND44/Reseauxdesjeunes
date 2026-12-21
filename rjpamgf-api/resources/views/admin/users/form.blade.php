@extends('admin.layout')
@use('App\Support\Icons')
@php
    $listUrl = route('admin.users.index');
    $err = fn ($key) => $errors->has($key) ? '<p class="error" id="u-'.$key.'-error">'.Icons::svg('alert', 16).'<span>'.e($errors->first($key)).'</span></p>' : '';
@endphp
@section('title', $user->exists ? 'Modifier le compte' : 'Créer un compte')
@section('eyebrow', 'Comptes')
@section('breadcrumb')<li><a href="{{ $listUrl }}">Comptes</a></li><li aria-current="page">{{ $user->exists ? $user->name : 'Nouveau' }}</li>@endsection

@section('content')
<form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card form-card" data-dirty-watch>
    @csrf @if ($user->exists) @method('put') @endif
    <div class="form-grid">
        <fieldset class="group">
            <legend class="group__title">Identité et profil</legend>
            <div class="group__body form-grid">
                <div class="field">
                    <label class="field__label" for="u-name">Nom<span class="req" aria-hidden="true">*</span></label>
                    <input id="u-name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="off" @class(['is-invalid' => $errors->has('name')])>
                    {!! $err('name') !!}
                </div>
                <div class="field">
                    <label class="field__label" for="u-email">E-mail<span class="req" aria-hidden="true">*</span></label>
                    <input type="email" id="u-email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off" @class(['is-invalid' => $errors->has('email')])>
                    {!! $err('email') !!}
                </div>
                <div class="field">
                    <label class="field__label" for="u-role">Profil<span class="req" aria-hidden="true">*</span></label>
                    <select id="u-role" name="role" data-role-select @class(['is-invalid' => $errors->has('role')])>@foreach (config('rjpamgf.roles') as $k => $l)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $l }}</option>@endforeach</select>
                    {!! $err('role') !!}
                </div>
                <div class="field" data-region-field>
                    <label class="field__label" for="u-region">Région (point focal)</label>
                    <select id="u-region" name="region_slug" @class(['is-invalid' => $errors->has('region_slug')])><option value="">Aucune</option>@foreach (config('rjpamgf.regions') as $k => $l)<option value="{{ $k }}" @selected(old('region_slug', $user->region_slug) === $k)>{{ $l }}</option>@endforeach</select>
                    {!! $err('region_slug') !!}
                </div>
                <div class="field field--switch">
                    <input type="hidden" name="active" value="0">
                    <label class="switch" for="u-active"><input type="checkbox" role="switch" id="u-active" name="active" value="1" @checked(old('active', $user->active ?? true))><span>Compte actif</span></label>
                </div>
            </div>
        </fieldset>
        <fieldset class="group">
            <legend class="group__title">Mot de passe</legend>
            <div class="group__body form-grid">
                <div class="field">
                    <label class="field__label" for="u-password">Mot de passe @if(!$user->exists)<span class="req" aria-hidden="true">*</span>@endif</label>
                    <input type="password" id="u-password" name="password" autocomplete="new-password" aria-describedby="u-password-help" @class(['is-invalid' => $errors->has('password')])>
                    {!! $err('password') !!}
                </div>
                <div class="field">
                    <label class="field__label" for="u-password2">Confirmer le mot de passe</label>
                    <input type="password" id="u-password2" name="password_confirmation" autocomplete="new-password">
                </div>
                <small class="help form-grid__full" id="u-password-help">10 caractères minimum, avec des lettres et des chiffres.{{ $user->exists ? ' Laisser vide pour ne pas changer.' : '' }}</small>
            </div>
        </fieldset>
    </div>
    @include('admin.fields.savebar', ['submit' => 'Enregistrer', 'cancel' => $listUrl])
</form>
@endsection
