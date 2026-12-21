@extends('admin.layout')
@use('App\Support\Icons')
@use('App\Support\Lang')
@php
    $canArrange = auth()->user()->hasRole('admin', 'communication');
    $front = rtrim(config('rjpamgf.front_url'), '/');
    $path = (string) $page->path;
    $pageTitle = $page->tr('title', 'fr') ?? $page->slug;
    $types = \App\Http\Controllers\Admin\BlockController::allowedTypes();
@endphp
@section('title', $pageTitle)
@section('breadcrumb')<li><a href="{{ route('admin.pages.index') }}">Pages du site</a></li><li aria-current="page">{{ $pageTitle }}</li>@endsection
@section('lead')
    Cette page est composée de {{ $blocks->count() }} bloc{{ $blocks->count() > 1 ? 's' : '' }}. Modifiez leur contenu, changez leur ordre ou masquez-les : le site se met à jour immédiatement.
@endsection
@section('actions')
    <a href="{{ route('admin.pages.edit', $page) }}" class="btn btn--ghost btn--sm">{{ Icons::svg('edit', 18) }} Bandeau et réglages</a>
    <a href="{{ $front }}{{ $path !== '' ? '/'.$path : '/' }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">{{ Icons::svg('external', 18) }} Voir en français</a>
    <a href="{{ $front }}/en{{ $path !== '' ? '/'.$path : '' }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">{{ Icons::svg('globe', 18) }} Voir en anglais</a>
@endsection

@section('content')
@if ($blocks->isEmpty())
    <div class="card empty">
        <span class="empty__icon">{{ Icons::svg('layers', 34) }}</span>
        <p>Cette page n'a pas encore de bloc.</p>
    </div>
@else
    <ol class="blocks">
        @foreach ($blocks as $block)
            @php $title = Lang::pick($block->data['title'] ?? null, 'fr') ?? (Lang::pick($block->data['quote'] ?? null, 'fr') ?? ''); @endphp
            <li @class(['block-card', 'is-hidden' => !$block->visible])>
                <span class="block-card__num" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="block-card__body">
                    <span class="block-card__name">
                        <a href="{{ route('admin.blocks.edit', $block) }}">{{ $block->typeLabel() }}</a>
                        @unless ($block->visible)<span class="badge badge--grey">{{ Icons::svg('eye-off', 14) }} Masqué</span>@endunless
                    </span>
                    <span class="block-card__preview">{{ $title !== '' ? \Illuminate\Support\Str::limit($title, 110) : 'Sans titre' }}</span>
                </div>
                <div class="icon-actions">
                    @if ($canArrange)
                        <form method="post" action="{{ route('admin.blocks.move', [$block, 'up']) }}">@csrf<button class="icon-btn" title="Monter" aria-label="Monter le bloc {{ $block->typeLabel() }}" @disabled($loop->first)>{{ Icons::svg('up', 18) }}</button></form>
                        <form method="post" action="{{ route('admin.blocks.move', [$block, 'down']) }}">@csrf<button class="icon-btn" title="Descendre" aria-label="Descendre le bloc {{ $block->typeLabel() }}" @disabled($loop->last)>{{ Icons::svg('down', 18) }}</button></form>
                        <form method="post" action="{{ route('admin.blocks.toggle', $block) }}">@csrf
                            <button class="icon-btn" title="{{ $block->visible ? 'Masquer' : 'Afficher' }}" aria-label="{{ $block->visible ? 'Masquer' : 'Afficher' }} le bloc {{ $block->typeLabel() }}">{{ Icons::svg($block->visible ? 'eye-off' : 'eye', 18) }}</button>
                        </form>
                    @endif
                    <a href="{{ route('admin.blocks.edit', $block) }}" class="icon-btn icon-btn--red" title="Modifier" aria-label="Modifier le bloc {{ $block->typeLabel() }}">{{ Icons::svg('edit', 18) }}</a>
                    @if ($canArrange)
                        <form method="post" action="{{ route('admin.blocks.duplicate', $block) }}">@csrf
                            <button class="icon-btn" title="Dupliquer" aria-label="Dupliquer le bloc {{ $block->typeLabel() }}">{{ Icons::svg('layers', 18) }}</button>
                        </form>
                        <form method="post" action="{{ route('admin.blocks.destroy', $block) }}" data-confirm="Supprimer définitivement le bloc « {{ $block->typeLabel() }} » ?">@csrf @method('delete')
                            <button class="icon-btn icon-btn--danger" title="Supprimer" aria-label="Supprimer le bloc {{ $block->typeLabel() }}">{{ Icons::svg('trash', 18) }}</button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif

@if ($canArrange && $types)
    <form method="post" action="{{ route('admin.blocks.store', $page->slug) }}" class="card form-card add-block">
        @csrf
        <h2 class="card__title">{{ Icons::svg('plus', 20) }} Ajouter un bloc</h2>
        <div class="add-block__row">
            <div class="field">
                <label class="field__label" for="new-block-type">Type de bloc</label>
                <select id="new-block-type" name="type" required>
                    @foreach ($types as $t)<option value="{{ $t }}">{{ config("rjpamgf.block_types.$t", $t) }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn--red">{{ Icons::svg('plus', 18) }} Ajouter</button>
        </div>
        <small class="help">Le bloc est ajouté en fin de page et reste masqué jusqu'à ce que vous l'affichiez.</small>
    </form>
@endif
@endsection
