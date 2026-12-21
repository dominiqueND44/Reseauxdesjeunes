{{--
    Classement : un nom, une barre et un chiffre par ligne (barres alignées, une seule teinte).
    Variables : $items = [{ label, value, path? }], $empty (texte si vide), $share (bool : afficher la part en %)
--}}
@php
    $total = array_sum(array_column($items, 'value'));
    $max = max(1, ...array_column($items ?: [['value' => 0]], 'value'));
    $share ??= false;
@endphp
@if (! $items)
    <p class="muted small">{{ $empty ?? 'Aucune donnée sur la période.' }}</p>
@else
    <ul class="meter-list">
        @foreach ($items as $item)
            @php $pct = $total ? round($item['value'] / $total * 100) : 0; @endphp
            <li class="meter-row" title="{{ $item['label'] }} : {{ number_format($item['value'], 0, ',', ' ') }}{{ $share ? " ($pct %)" : '' }}">
                <span class="meter-row__label">{{ $item['label'] }}</span>
                <span class="meter-row__track" aria-hidden="true"><span class="meter-row__bar" style="width: {{ max(2, round($item['value'] / $max * 100, 1)) }}%"></span></span>
                <span class="meter-row__value">{{ number_format($item['value'], 0, ',', ' ') }}@if ($share)<small> {{ $pct }} %</small>@endif</span>
            </li>
        @endforeach
    </ul>
@endif
