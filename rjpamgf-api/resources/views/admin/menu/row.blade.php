@use('App\Support\Icons')
@php
    $formId = 'menu-'.$item->id;
    $labelFr = $item->label['fr'] ?? '';
@endphp
<tr @class(['is-child' => $child])>
    <td class="w-order">
        <span class="icon-actions">
            <form method="post" action="{{ route('admin.menu.move', [$item, 'up']) }}">@csrf<button class="icon-btn icon-btn--sm" @disabled($first) title="Monter" aria-label="Monter {{ $labelFr }}">{{ Icons::svg('up', 16) }}</button></form>
            <form method="post" action="{{ route('admin.menu.move', [$item, 'down']) }}">@csrf<button class="icon-btn icon-btn--sm" @disabled($last) title="Descendre" aria-label="Descendre {{ $labelFr }}">{{ Icons::svg('down', 16) }}</button></form>
        </span>
    </td>
    <td>@if($child)<span class="indent" aria-hidden="true">&#8627;</span>@endif<input form="{{ $formId }}" name="label[fr]" value="{{ $labelFr }}" required aria-label="Libellé français"></td>
    <td><input form="{{ $formId }}" name="label[en]" value="{{ $item->label['en'] ?? '' }}" aria-label="Libellé anglais" @class(['is-missing-en' => trim($item->label['en'] ?? '') === ''])></td>
    <td><input form="{{ $formId }}" name="path" value="{{ $item->path }}" aria-label="Lien" spellcheck="false" placeholder="(accueil)"></td>
    <td>
        <input form="{{ $formId }}" type="hidden" name="visible" value="0">
        <label class="switch"><input form="{{ $formId }}" type="checkbox" role="switch" name="visible" value="1" @checked($item->visible)><span class="sr-only">Visible</span></label>
    </td>
    <td class="w-actions">
        <span class="icon-actions">
            <form id="{{ $formId }}" method="post" action="{{ route('admin.menu.update', $item) }}">@csrf @method('put')<button class="icon-btn" title="Enregistrer cette ligne" aria-label="Enregistrer {{ $labelFr }}">{{ Icons::svg('check', 18) }}</button></form>
            <form method="post" action="{{ route('admin.menu.destroy', $item) }}" data-confirm="Supprimer cette entrée{{ $child ? '' : ' et ses sous-entrées' }} ?">@csrf @method('delete')<button class="icon-btn icon-btn--danger" title="Supprimer" aria-label="Supprimer {{ $labelFr }}">{{ Icons::svg('trash', 18) }}</button></form>
        </span>
    </td>
</tr>
