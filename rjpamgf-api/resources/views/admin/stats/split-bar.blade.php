{{--
    Répartition d'un tout (4 parts au plus) : barre segmentée haute + légende avec chiffres.
    Variables : $parts = [{ label, value }], $empty (texte si vide)
    Chaque part porte sa part en % si elle a la place ; la légende donne nom et nombre (et le % des parts trop étroites).
--}}
@php
    $total = array_sum(array_column($parts, 'value'));
    $parts = array_values(array_filter($parts, fn ($p) => $p['value'] > 0));
@endphp
@if (! $total)
    <p class="muted small">{{ $empty ?? 'Aucune donnée sur la période.' }}</p>
@else
    @php
        $described = collect($parts)->map(fn ($p) => $p['label'].' '.round($p['value'] / $total * 100).' %')->implode(', ');
    @endphp
    <div class="split" role="img" aria-label="Répartition : {{ $described }}">
        @foreach ($parts as $i => $part)
            @php $pct = $part['value'] / $total * 100; @endphp
            <span class="split__part viz-fill--{{ $i + 1 }} split__part--{{ $i + 1 }}" style="flex-grow: {{ round($pct, 2) }}" title="{{ $part['label'] }} : {{ number_format($part['value'], 0, ',', ' ') }} ({{ round($pct) }} %)">
                @if ($pct >= 12)<span class="split__label">{{ round($pct) }} %</span>@endif
            </span>
        @endforeach
    </div>
    <ul class="split-legend">
        @foreach ($parts as $i => $part)
            <li>
                <span class="viz-swatch viz-fill--{{ $i + 1 }}"></span>
                <span class="split-legend__name">{{ $part['label'] }}</span>
                <strong>{{ number_format($part['value'], 0, ',', ' ') }}</strong>
                @if ($part['value'] / $total * 100 < 12)<small>{{ round($part['value'] / $total * 100) }} %</small>@endif
            </li>
        @endforeach
    </ul>
@endif
