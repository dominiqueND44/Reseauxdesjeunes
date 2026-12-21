{{--
    Un élément d'une liste (repeater). $index est null dans le modèle <template> : admin.js renumérote.
    Variables héritées : $field, $editFr ; propres : $rowPath, $row.
--}}
@use('App\Support\Icons')
<div class="repeater__row" data-row>
    <div class="repeater__head">
        <span class="repeater__num"><b data-row-number>{{ $index === null ? '' : str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</b><span>Élément</span></span>
        <span class="icon-actions">
            <button type="button" class="icon-btn icon-btn--sm" data-row-up title="Monter" aria-label="Monter cet élément">{{ Icons::svg('up', 18) }}</button>
            <button type="button" class="icon-btn icon-btn--sm" data-row-down title="Descendre" aria-label="Descendre cet élément">{{ Icons::svg('down', 18) }}</button>
            <button type="button" class="icon-btn icon-btn--sm icon-btn--danger" data-row-remove title="Retirer" aria-label="Retirer cet élément">{{ Icons::svg('trash', 18) }}</button>
        </span>
    </div>
    <div class="form-grid">
        @foreach ($field['fields'] as $sub)
            @include('admin.fields.field', ['field' => $sub, 'path' => $rowPath, 'value' => $row[$sub['name']] ?? null])
        @endforeach
    </div>
</div>
