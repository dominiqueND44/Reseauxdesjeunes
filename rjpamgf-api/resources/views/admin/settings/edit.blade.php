@extends('admin.layout')
@section('title', 'Réglages du site')
@section('eyebrow', 'Gestion')
@section('breadcrumb')<li aria-current="page">Réglages</li>@endsection
@section('lead', "Ces informations apparaissent dans l'en-tête, le pied de page et les formulaires du site.")

@section('content')
<form method="post" action="{{ route('admin.settings.update') }}" class="card form-card" data-dirty-watch>
    @csrf @method('put')
    <div class="form-grid">
        @foreach ($fields as $field)
            @include('admin.fields.field', ['field' => $field, 'path' => '', 'value' => $values[$field['name']] ?? null, 'editFr' => true])
        @endforeach
    </div>
    @include('admin.fields.savebar', ['submit' => 'Enregistrer', 'cancel' => route('admin.dashboard')])
</form>
@endsection
