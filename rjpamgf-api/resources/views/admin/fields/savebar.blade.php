{{--
    Barre d'enregistrement collée en bas du formulaire.
    Variables : $submit (texte du bouton), $cancel (URL ou null), $publicUrl (facultatif)
--}}
@use('App\Support\Icons')
<div class="savebar" data-savebar>
    <span class="savebar__status" aria-live="polite">
        <span class="savebar__clean">Aucune modification</span>
        <span class="savebar__dirty">Modifications non enregistrées</span>
    </span>
    @if (!empty($publicUrl))
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn--ghost">{{ Icons::svg('eye', 20) }} Voir sur le site<span class="sr-only"> (nouvel onglet)</span></a>
    @endif
    @if (!empty($cancel))
        <a href="{{ $cancel }}" class="btn btn--ghost" data-cancel>Annuler</a>
    @endif
    <button class="btn btn--red">{{ Icons::svg('check', 20) }} {{ $submit ?? 'Enregistrer' }}</button>
</div>
