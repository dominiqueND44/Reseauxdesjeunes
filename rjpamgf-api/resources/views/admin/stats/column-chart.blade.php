{{--
    Histogramme en colonnes (une ou plusieurs séries de même unité : un seul axe).
    Variables : $groups = [{ label, title, values: [n, ...] }], $series = ['Pages vues', ...], $caption (description accessible)
    Survol et clavier (flèches) : infobulle par colonne (admin.js) ; seule la plus haute valeur est écrite ; tableau des données en dessous.
--}}
@php
    // $compact : version étroite (cartes en demi-largeur), dessinée à sa taille réelle pour garder des textes lisibles
    $compact ??= false;
    [$W, $H] = $compact ? [460, 220] : [800, 230];
    $padL = 44; $padR = 12; $padT = 24; $padB = 30;
    $n = max(1, count($groups));
    $k = count($series);
    $max = max(1, ...array_merge([0], ...array_map(fn ($g) => $g['values'], $groups ?: [['values' => [0]]])));
    $raw = $max / 4;
    $mag = 10 ** floor(log10(max($raw, 1)));
    $step = max(1, collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($s) => $s >= $raw) ?? $mag * 10);
    $top = $step * ceil($max / $step);
    $plotW = $W - $padL - $padR;
    $plotH = $H - $padT - $padB;
    $band = $plotW / $n;
    $barW = min(24, max(4, ($band * 0.7 - 2 * ($k - 1)) / $k));
    $groupW = $barW * $k + 2 * ($k - 1);
    $y = fn ($v) => $padT + $plotH - ($v / $top) * $plotH;
    $base = $padT + $plotH;
    // Colonne arrondie en haut (4 px), carrée à la base
    $bar = function ($x, $w, $v) use ($y, $base) {
        $top = $y($v);
        $h = $base - $top;
        if ($h <= 0) {
            return null;
        }
        $r = min(4, $w / 2, $h);
        return sprintf('M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z',
            $x, $base, $top + $r, $x, $top, $x + $r, $top, $x + $w - $r, $x + $w, $top, $x + $w, $top + $r, $base);
    };
    $every = max(1, (int) ceil($n / ($compact ? 8 : 14)));
    $fmt = fn ($v) => number_format($v, 0, ',', ' ');
    // La plus haute colonne porte sa valeur
    $peak = ['g' => null, 's' => null, 'v' => -1];
    foreach ($groups as $gi => $g) {
        foreach ($g['values'] as $si => $v) {
            if ($v > $peak['v']) { $peak = ['g' => $gi, 's' => $si, 'v' => $v]; }
        }
    }
    $geo = ['w' => $W, 'padL' => $padL, 'band' => $band, 'padT' => $padT, 'plotH' => $plotH];
@endphp
<div class="viz" data-col-chart data-groups="{{ json_encode($groups) }}" data-series="{{ json_encode($series) }}" data-geo="{{ json_encode($geo) }}">
    @if ($k > 1)
        <ul class="viz-legend" aria-hidden="true">
            @foreach ($series as $si => $name)<li><span class="viz-swatch viz-fill--{{ $si + 1 }}"></span>{{ $name }}</li>@endforeach
        </ul>
    @endif
    {{-- Sur téléphone, le grand histogramme garde une largeur lisible et défile horizontalement --}}
    <div @class(["viz-frame", "viz-frame--wide" => ! $compact])>
      <div class="viz-canvas">
        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="viz-svg" role="img" tabindex="0"
             aria-label="{{ $caption }}. Utilisez les flèches gauche et droite pour lire chaque valeur. Les données sont aussi dans le tableau ci-dessous.">
            @for ($t = 0; $t <= $top; $t += $step)
                <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ round($y($t), 1) }}" y2="{{ round($y($t), 1) }}" class="viz-grid" />
                <text x="{{ $padL - 8 }}" y="{{ round($y($t), 1) + 4 }}" class="viz-tick" text-anchor="end">{{ $t >= 10000 ? $fmt($t / 1000).' k' : $fmt($t) }}</text>
            @endfor
            <rect class="viz-band" x="0" y="{{ $padT }}" width="{{ round($band, 1) }}" height="{{ $plotH }}" hidden />
            @foreach ($groups as $gi => $g)
                @php $x0 = $padL + $gi * $band + ($band - $groupW) / 2; @endphp
                @foreach ($g['values'] as $si => $v)
                    @php $d = $bar($x0 + $si * ($barW + 2), $barW, $v); @endphp
                    @if ($d)<path d="{{ $d }}" class="viz-col viz-fill--{{ $si + 1 }}" />@endif
                    @if ($gi === $peak['g'] && $si === $peak['s'] && $v > 0)
                        <text x="{{ round($x0 + $si * ($barW + 2) + $barW / 2, 1) }}" y="{{ round($y($v), 1) - 6 }}" class="viz-end" text-anchor="middle">{{ $fmt($v) }}</text>
                    @endif
                @endforeach
                @if ($gi % $every === 0 || $gi === $n - 1)
                    <text x="{{ round($padL + ($gi + 0.5) * $band, 1) }}" y="{{ $H - 8 }}" class="viz-tick" text-anchor="middle">{{ $g['label'] }}</text>
                @endif
            @endforeach
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $base }}" y2="{{ $base }}" class="viz-axis" />
            <rect class="viz-hit" x="{{ $padL }}" y="{{ $padT }}" width="{{ $plotW }}" height="{{ $plotH }}" />
        </svg>
        <div class="viz-tip" role="status" hidden></div>
      </div>
    </div>
    <details class="viz-table">
        <summary>Voir les données</summary>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col"></th>@foreach ($series as $name)<th scope="col">{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($groups as $g)
                        <tr><td>{{ $g['title'] }}</td>@foreach ($g['values'] as $v)<td class="num">{{ $fmt($v) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
