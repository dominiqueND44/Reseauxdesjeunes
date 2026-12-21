@extends('admin.layout')
@use('App\Support\Icons')
@use('App\Http\Controllers\Admin\StatsController')
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $query = request()->only(['periode', 'annee', 'trimestre', 'mois']);
    $prevLabel = match ($p['kind']) { 'annee' => "l'année précédente", 'trimestre' => 'le trimestre précédent', 'mois' => 'le mois précédent', default => 'la période précédente' };

    // Évolution par rapport à la période précédente : « up » est-il une bonne nouvelle ?
    $delta = function (?float $now, ?float $before, bool $upIsGood = true) {
        if ($now === null || $before === null || $before == 0) {
            return null;
        }
        $pct = round(($now - $before) / $before * 100);
        $good = $pct == 0 ? null : (($pct > 0) === $upIsGood);

        return ['pct' => $pct, 'class' => $good === null ? 'flat' : ($good ? 'good' : 'bad')];
    };
    $tiles = [
        ['Pages vues', $fmt($totals['views']), $delta($totals['views'], $previous['views'])],
        ['Visites', $fmt($totals['visits']), $delta($totals['visits'], $previous['visits'])],
        ['Pages par visite', number_format($totals['pagesPerVisit'], 1, ',', ' '), $delta($totals['pagesPerVisit'], $previous['pagesPerVisit'])],
        ['Taux de rebond', $totals['bounce'] === null ? '-' : $totals['bounce'].' %', $delta($totals['bounce'], $previous['bounce'], false)],
        ['Temps moyen par page', $totals['avgSeconds'] === null ? '-' : ($totals['avgSeconds'] >= 60 ? intdiv($totals['avgSeconds'], 60).' min '.str_pad($totals['avgSeconds'] % 60, 2, '0', STR_PAD_LEFT) : $totals['avgSeconds'].' s'), $delta($totals['avgSeconds'], $previous['avgSeconds'])],
        ['Formulaires reçus', $fmt($totals['forms']), $delta($totals['forms'], $previous['forms'])],
    ];
    $vitalValue = function (string $metric, ?float $v) {
        if ($v === null) {
            return '-';
        }
        if ($metric === 'cls') {
            return number_format($v, 2, ',', ' ');
        }

        return $v >= 1000 ? number_format($v / 1000, 1, ',', ' ').' s' : number_format($v, 0, ',', ' ').' ms';
    };
    $statusLabel = ['good' => ['Bon', 'badge--green', 'check'], 'warning' => ['À améliorer', 'badge--yellow', 'alert'], 'poor' => ['Lent', 'badge--red', 'alert']];
@endphp
@section('title', 'Statistiques')
@section('breadcrumb')<li aria-current="page">Statistiques</li>@endsection
@section('lead', 'Fréquentation du site public, provenance des visiteurs, contenus consultés et performance. Mesure sans cookie ni donnée personnelle.')
@section('actions')
    <a href="{{ route('admin.stats.export', $query) }}" class="btn btn--ghost btn--sm">{{ Icons::svg('download', 18) }} Exporter en CSV</a>
@endsection

@section('content')
{{-- Filtres : une ligne, au-dessus de tout ce qu'ils filtrent --}}
<form method="get" class="toolbar stats-filters" data-stats-filters>
    <div class="toolbar__filters">
        <label class="sr-only" for="st-periode">Période</label>
        <select id="st-periode" name="periode" data-period>
            @foreach (['mois' => 'Mois', 'trimestre' => 'Trimestre', 'annee' => 'Année', '30j' => '30 derniers jours', '7j' => '7 derniers jours'] as $k => $l)
                <option value="{{ $k }}" @selected($p['kind'] === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="st-mois">Mois</label>
        <select id="st-mois" name="mois" data-show-for="mois">
            @foreach ($months as $i => $m)<option value="{{ $i + 1 }}" @selected($p['month'] === $i + 1)>{{ ucfirst($m) }}</option>@endforeach
        </select>
        <label class="sr-only" for="st-trimestre">Trimestre</label>
        <select id="st-trimestre" name="trimestre" data-show-for="trimestre">
            @foreach ([1 => 'T1 (janv. - mars)', 2 => 'T2 (avr. - juin)', 3 => 'T3 (juil. - sept.)', 4 => 'T4 (oct. - déc.)'] as $k => $l)<option value="{{ $k }}" @selected($p['quarter'] === $k)>{{ $l }}</option>@endforeach
        </select>
        <label class="sr-only" for="st-annee">Année</label>
        <select id="st-annee" name="annee" data-show-for="mois trimestre annee">
            @foreach (array_reverse($years) as $y)<option value="{{ $y }}" @selected($p['year'] === $y)>{{ $y }}</option>@endforeach
        </select>
        <button class="btn btn--ghost btn--sm">Afficher</button>
    </div>
</form>

<h2 class="stats-period">{{ $p['label'] }} <small>du {{ $p['start']->format('d/m/Y') }} au {{ $p['end']->format('d/m/Y') }}</small></h2>

{{-- Indicateurs clés --}}
<section class="stat-tiles" aria-label="Indicateurs clés">
    @foreach ($tiles as [$label, $value, $d])
        <div class="stat-tile">
            <p class="stat-tile__label">{{ $label }}</p>
            <p class="stat-tile__value">{{ $value }}</p>
            @if ($d)
                <p class="stat-tile__delta stat-tile__delta--{{ $d['class'] }}">
                    @if ($d['pct'] != 0){{ Icons::svg($d['pct'] > 0 ? 'up' : 'down', 14) }}@endif{{ $d['pct'] > 0 ? '+' : '' }}{{ $d['pct'] }} %
                    <span>par rapport à {{ $prevLabel }}</span>
                </p>
            @else
                <p class="stat-tile__delta stat-tile__delta--flat"><span>Pas de comparaison possible</span></p>
            @endif
        </div>
    @endforeach
</section>

{{-- Évolution --}}
<section class="card">
    <h2 class="card__title">{{ Icons::svg('chart', 20) }} Évolution de la fréquentation</h2>
    @if ($totals['views'] === 0)
        <p class="muted">Aucune visite enregistrée sur cette période. Les statistiques commencent à la mise en ligne de la mesure d'audience.</p>
    @else
        @include('admin.stats.column-chart', [
            'groups' => array_map(fn ($pt) => ['label' => $pt['label'], 'title' => $pt['title'], 'values' => [$pt['views'], $pt['visits']]], $trend),
            'series' => ['Pages vues', 'Visites'],
            'caption' => 'Histogramme des pages vues et des visites, '.mb_strtolower($p['label']),
        ])
    @endif
</section>

<div class="grid-2">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('history', 20) }} Visites selon l'heure</h2>
        @include('admin.stats.column-chart', ['compact' => true, 'groups' => $rhythm['hours'], 'series' => ['Visites'], 'caption' => "Histogramme des visites selon l'heure de la journée (heure de Dakar)"])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('calendar', 20) }} Visites selon le jour de la semaine</h2>
        @include('admin.stats.column-chart', ['compact' => true, 'groups' => $rhythm['weekdays'], 'series' => ['Visites'], 'caption' => 'Histogramme des visites selon le jour de la semaine'])
    </section>
</div>

<div class="grid-2">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('book', 20) }} Pages les plus consultées</h2>
        @include('admin.stats.meter-list', ['items' => $topPages])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('share', 20) }} Provenance des visiteurs</h2>
        @include('admin.stats.split-bar', ['parts' => $sources])
        @if ($referrers)
            <h3 class="stats-sub">Sites qui envoient des visiteurs</h3>
            @include('admin.stats.meter-list', ['items' => $referrers])
        @endif
    </section>
</div>

<div class="grid-3">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('phone', 20) }} Appareils</h2>
        @include('admin.stats.split-bar', ['parts' => $devices])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('globe', 20) }} Langue du site</h2>
        @include('admin.stats.split-bar', ['parts' => $languages])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('settings', 20) }} Navigateurs et systèmes</h2>
        @include('admin.stats.meter-list', ['items' => $browsers, 'share' => true])
        <h3 class="stats-sub">Systèmes</h3>
        @include('admin.stats.meter-list', ['items' => $systems, 'share' => true])
    </section>
</div>

<h2 class="section-title">Ce que cherchent et font les visiteurs</h2>
<div class="grid-2">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('search', 20) }} Recherches sur le site</h2>
        @include('admin.stats.meter-list', ['items' => $searches, 'empty' => 'Aucune recherche sur la période.'])
        <h3 class="stats-sub">Recherches sans résultat <small class="muted">(contenus à créer ?)</small></h3>
        @include('admin.stats.meter-list', ['items' => $emptySearches, 'empty' => 'Toutes les recherches ont trouvé un résultat.'])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('inbox', 20) }} Formulaires reçus</h2>
        @include('admin.stats.meter-list', ['items' => $forms])
        <h3 class="stats-sub">Page « Besoin d'aide ? »</h3>
        <p class="stats-note">{{ Icons::svg('shield', 16) }}<span>Bouton « Sortie rapide » utilisé <strong>{{ $fmt($quickExits) }}</strong> fois. Chiffre anonyme : il indique que des personnes en danger consultent la page.</span></p>
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('download', 20) }} Documents téléchargés</h2>
        @include('admin.stats.meter-list', ['items' => $downloads, 'empty' => 'Aucun téléchargement sur la période.'])
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('external', 20) }} Liens sortants (réseaux sociaux, partenaires...)</h2>
        @include('admin.stats.meter-list', ['items' => $outbound, 'empty' => 'Aucun lien sortant suivi sur la période.'])
    </section>
</div>

{{-- Performance --}}
<h2 class="section-title">Performance du site</h2>
<p class="muted small stats-intro">Mesurée sur les vrais visiteurs, à leur arrivée sur le site. Valeur retenue : 75 % des visiteurs ont une expérience au moins aussi bonne (méthode de Google).</p>
<section class="stat-tiles stat-tiles--vitals" aria-label="Indicateurs de performance">
    @foreach (StatsController::VITALS as $metric => [$label])
        @php $v = $perf['vitals'][$metric]; @endphp
        <div class="stat-tile">
            <p class="stat-tile__label">{{ $label }}</p>
            <p class="stat-tile__value">{{ $vitalValue($metric, $v['value']) }}</p>
            @if ($v['status'])
                @php [$sLabel, $sClass, $sIcon] = $statusLabel[$v['status']]; @endphp
                <p class="stat-tile__delta"><span class="badge {{ $sClass }}">{{ Icons::svg($sIcon, 12) }} {{ $sLabel }}</span> <span>{{ $fmt($v['samples']) }} mesures</span></p>
            @else
                <p class="stat-tile__delta stat-tile__delta--flat"><span>Pas encore de mesure</span></p>
            @endif
        </div>
    @endforeach
</section>

<section class="card">
    <h2 class="card__title">{{ Icons::svg('chart', 20) }} Vitesse d'affichage à l'arrivée sur le site</h2>
    @if (array_sum(array_map(fn ($b) => $b['values'][0], $speed)) === 0)
        <p class="muted small">Pas encore de mesure sur la période.</p>
    @else
        @include('admin.stats.column-chart', ['groups' => $speed, 'series' => ['Visites'], 'caption' => "Histogramme du temps d'affichage du contenu principal (LCP). Bon : moins de 2,5 s"])
        <p class="muted small">Objectif de Google : contenu principal affiché en moins de 2,5 secondes.</p>
    @endif
</section>

<div class="grid-2">
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('history', 20) }} Pages les plus lentes à s'afficher</h2>
        @if ($perf['slowPages']->isEmpty())
            <p class="muted small">Pas assez de mesures sur la période (3 par page au minimum).</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Page</th><th scope="col">Affichage (LCP)</th><th scope="col">Mesures</th></tr></thead>
                    <tbody>
                        @foreach ($perf['slowPages'] as $row)
                            @php $s = StatsController::vitalStatus('lcp_ms', $row['lcp']); @endphp
                            <tr>
                                <td>/{{ $row['path'] }}</td>
                                <td><span class="badge {{ $statusLabel[$s][1] }}">{{ $vitalValue('lcp_ms', $row['lcp']) }} - {{ $statusLabel[$s][0] }}</span></td>
                                <td class="num">{{ $row['samples'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($perf['byDevice']->isNotEmpty())
            <h3 class="stats-sub">Affichage selon l'appareil</h3>
            <ul class="stats-inline">
                @foreach ($perf['byDevice'] as $device => $lcp)
                    @php $s = StatsController::vitalStatus('lcp_ms', $lcp); @endphp
                    <li>{{ ['mobile' => 'Téléphone', 'tablet' => 'Tablette', 'desktop' => 'Ordinateur'][$device] ?? $device }} : <span class="badge {{ $statusLabel[$s][1] }}">{{ $vitalValue('lcp_ms', $lcp) }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>
    <section class="card">
        <h2 class="card__title">{{ Icons::svg('settings', 20) }} Temps de réponse de l'API</h2>
        @if ($perf['api']->isEmpty())
            <p class="muted small">Aucune requête mesurée sur la période.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Route</th><th scope="col">Appels</th><th scope="col">Moyenne</th><th scope="col">Maximum</th><th scope="col">Erreurs</th></tr></thead>
                    <tbody>
                        @foreach ($perf['api'] as $r)
                            <tr>
                                <td><code>/{{ $r['route'] }}</code></td>
                                <td class="num">{{ $fmt($r['hits']) }}</td>
                                <td class="num"><span class="badge {{ $r['avg'] <= 300 ? 'badge--green' : ($r['avg'] <= 800 ? 'badge--yellow' : 'badge--red') }}">{{ $fmt($r['avg']) }} ms</span></td>
                                <td class="num">{{ $fmt($r['max']) }} ms</td>
                                <td class="num">{{ $r['errors'] ? $fmt($r['errors']) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<section class="card">
    <h2 class="card__title">{{ Icons::svg('alert', 20) }} Pages introuvables (liens cassés)</h2>
    @include('admin.stats.meter-list', ['items' => array_map(fn ($r) => ['label' => '/'.$r['label'], 'value' => $r['value']], $notFound), 'empty' => 'Aucune page introuvable consultée sur la période.'])
</section>

<p class="stats-privacy">{{ Icons::svg('shield', 16) }} Confidentialité : aucun cookie, aucune adresse IP enregistrée. Un visiteur est compté une fois par jour grâce à une empreinte anonyme qui change chaque jour ; on ne peut donc pas suivre une personne d'un jour à l'autre. Les « visites » d'un mois additionnent les visiteurs de chaque jour. Données conservées 25 mois.</p>
@endsection
