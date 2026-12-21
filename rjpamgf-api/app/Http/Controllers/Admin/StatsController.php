<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\PageView;
use App\Models\Project;
use App\Models\ProjectIdea;
use App\Models\SiteEvent;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Statistiques du site public : fréquentation (année, trimestre, mois, 30 ou 7 derniers jours),
 * provenance, contenus, recherches, téléchargements, performance.
 * Une « visite » = un visiteur compté une fois par jour (mesure sans cookie, voir App\Support\Visitor).
 */
class StatsController extends Controller
{
    private const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    private const MONTH_NAMES = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** Seuils Web Vitals de Google : [bon, à améliorer] (au-delà : lent) */
    public const VITALS = [
        'lcp_ms' => ['Affichage du contenu principal (LCP)', 2500, 4000, 'ms'],
        'fcp_ms' => ['Premier affichage (FCP)', 1800, 3000, 'ms'],
        'ttfb_ms' => ['Réponse du serveur (TTFB)', 800, 1800, 'ms'],
        'inp_ms' => ['Réactivité aux clics (INP)', 200, 500, 'ms'],
        'cls' => ['Stabilité de la mise en page (CLS)', 0.1, 0.25, ''],
    ];

    /**
     * Période demandée et période précédente de même durée.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable, prevStart: CarbonImmutable, prevEnd: CarbonImmutable, unit: string, label: string, kind: string, year: int, quarter: int, month: int}
     */
    private function period(Request $request): array
    {
        $now = CarbonImmutable::now();
        $kind = in_array($request->query('periode'), ['annee', 'trimestre', 'mois', '30j', '7j'], true) ? $request->query('periode') : 'mois';
        $year = (int) $request->query('annee', $now->year);
        $year = $year >= 2020 && $year <= $now->year + 1 ? $year : $now->year;
        $quarter = min(4, max(1, (int) $request->query('trimestre', $now->quarter)));
        $month = min(12, max(1, (int) $request->query('mois', $now->month)));

        [$start, $end, $unit, $label] = match ($kind) {
            'annee' => [CarbonImmutable::create($year)->startOfYear(), CarbonImmutable::create($year)->endOfYear(), 'month', "Année $year"],
            'trimestre' => [
                CarbonImmutable::create($year, ($quarter - 1) * 3 + 1)->startOfMonth(),
                CarbonImmutable::create($year, $quarter * 3)->endOfMonth(),
                'week', "Trimestre $quarter $year",
            ],
            '30j' => [$now->subDays(29)->startOfDay(), $now->endOfDay(), 'day', '30 derniers jours'],
            '7j' => [$now->subDays(6)->startOfDay(), $now->endOfDay(), 'day', '7 derniers jours'],
            default => [CarbonImmutable::create($year, $month)->startOfMonth(), CarbonImmutable::create($year, $month)->endOfMonth(), 'day', ucfirst(self::MONTH_NAMES[$month - 1])." $year"],
        };

        $days = (int) $start->diffInDays($end->startOfDay()) + 1;
        $prevEnd = $start->subDay()->endOfDay();
        $prevStart = in_array($kind, ['annee', 'trimestre', 'mois'], true)
            ? match ($kind) {
                'annee' => $start->subYear(),
                'trimestre' => $start->subMonths(3),
                default => $start->subMonth(),
            }
        : $prevEnd->subDays($days - 1)->startOfDay();

        return compact('start', 'end', 'prevStart', 'prevEnd', 'unit', 'label', 'kind', 'year', 'quarter', 'month');
    }

    private function views(CarbonImmutable $start, CarbonImmutable $end)
    {
        return PageView::query()->whereBetween('visited_on', [$start->toDateString(), $end->toDateString()]);
    }

    private function events(CarbonImmutable $start, CarbonImmutable $end, string $type)
    {
        return SiteEvent::query()->where('type', $type)->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()]);
    }

    /**
     * Indicateurs principaux d'une période.
     *
     * @return array{views: int, visits: int, pagesPerVisit: float, bounce: ?float, avgSeconds: ?int, forms: int}
     */
    private function totals(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $views = $this->views($start, $end)->count();
        $perVisit = $this->views($start, $end)->select('visited_on', 'visitor_hash', DB::raw('COUNT(*) as n'))->groupBy('visited_on', 'visitor_hash')->get();
        $visits = $perVisit->count();
        $avgMs = $this->views($start, $end)->whereNotNull('duration_ms')->where('duration_ms', '<=', 30 * 60 * 1000)->avg('duration_ms');
        $range = [$start, $end];

        return [
            'views' => $views,
            'visits' => $visits,
            'pagesPerVisit' => $visits ? round($views / $visits, 1) : 0.0,
            'bounce' => $visits ? round($perVisit->where('n', 1)->count() / $visits * 100) : null,
            'avgSeconds' => $avgMs !== null ? (int) round($avgMs / 1000) : null,
            'forms' => ProjectIdea::whereBetween('created_at', $range)->count()
                + Membership::whereBetween('created_at', $range)->count()
                + NewsletterSubscriber::whereBetween('created_at', $range)->count(),
        ];
    }

    /**
     * Pages vues et visites par jour, semaine ou mois.
     *
     * @return list<array{label: string, title: string, views: int, visits: int}>
     */
    private function trend(array $p): array
    {
        $daily = $this->views($p['start'], $p['end'])
            ->select('visited_on', DB::raw('COUNT(*) as views'), DB::raw('COUNT(DISTINCT visitor_hash) as visits'))
            ->groupBy('visited_on')->get()
            ->keyBy(fn ($row) => CarbonImmutable::parse($row->visited_on)->toDateString());

        $buckets = [];
        foreach (CarbonPeriod::create($p['start'], $p['end']->startOfDay()) as $day) {
            $day = CarbonImmutable::instance($day);
            [$key, $label, $title] = match ($p['unit']) {
                'month' => [$day->format('Y-m'), self::MONTHS[$day->month - 1], ucfirst(self::MONTH_NAMES[$day->month - 1]).' '.$day->year],
                'week' => [$day->startOfWeek()->toDateString(), $day->startOfWeek()->format('d/m'), 'Semaine du '.$day->startOfWeek()->format('d/m/Y')],
                default => [$day->toDateString(), $day->format('d/m'), $day->format('d/m/Y')],
            };
            $buckets[$key] ??= ['label' => $label, 'title' => $title, 'views' => 0, 'visits' => 0];
            $row = $daily->get($day->toDateString());
            $buckets[$key]['views'] += (int) ($row->views ?? 0);
            $buckets[$key]['visits'] += (int) ($row->visits ?? 0);
        }

        return array_values($buckets);
    }

    /**
     * Classement par une colonne : [{ label, value }], du plus grand au plus petit.
     *
     * @return list<array{label: string, value: int}>
     */
    private function ranking($query, string $column, int $limit = 8, ?array $labels = null): array
    {
        return $query->select($column, DB::raw('COUNT(*) as n'))
            ->groupBy($column)->orderByDesc('n')->limit($limit)->get()
            ->map(fn ($row) => [
                'label' => $labels[$row->{$column}] ?? ((string) $row->{$column} === '' ? 'Accueil' : (string) $row->{$column}),
                'value' => (int) $row->n,
            ])->all();
    }

    /** Titres lisibles des pages les plus vues (pages du site, actualités, projets) */
    private function pageTitles(Collection $paths): array
    {
        $titles = [];
        $pages = Page::whereIn('path', $paths)->get(['path', 'title']);
        foreach ($pages as $p) {
            $titles[(string) $p->path] = $p->tr('title', 'fr');
        }
        $titles[''] = "Page d'accueil";
        $slugs = $paths->map(fn ($p) => preg_match('#^actualites/([^/]+)$#', $p, $m) ? $m[1] : null)->filter();
        foreach (News::whereIn('slug', $slugs)->get(['slug', 'title']) as $n) {
            $titles['actualites/'.$n->slug] = 'Actualité : '.$n->tr('title', 'fr');
        }
        $slugs = $paths->map(fn ($p) => preg_match('#^nos-actions/projets/([^/]+)$#', $p, $m) ? $m[1] : null)->filter();
        foreach (Project::whereIn('slug', $slugs)->get(['slug', 'title']) as $pr) {
            $titles['nos-actions/projets/'.$pr->slug] = 'Projet : '.$pr->tr('title', 'fr');
        }

        return $titles;
    }

    /** 75e centile (référence Google pour les Web Vitals) */
    private function p75(Collection $values): ?float
    {
        $sorted = $values->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v)->sort()->values();
        if ($sorted->isEmpty()) {
            return null;
        }

        return $sorted[(int) floor(0.75 * ($sorted->count() - 1))];
    }

    /** good | warning | poor */
    public static function vitalStatus(string $metric, ?float $value): ?string
    {
        if ($value === null) {
            return null;
        }
        [, $good, $warning] = self::VITALS[$metric];

        return $value <= $good ? 'good' : ($value <= $warning ? 'warning' : 'poor');
    }

    private function performance(array $p): array
    {
        $rows = $this->views($p['start'], $p['end'])->where('is_landing', true)
            ->get(['path', 'device', 'ttfb_ms', 'fcp_ms', 'lcp_ms', 'cls', 'inp_ms']);
        $all = $this->views($p['start'], $p['end'])->whereNotNull('inp_ms')->pluck('inp_ms');

        $vitals = [];
        foreach (array_keys(self::VITALS) as $metric) {
            $value = $this->p75($metric === 'inp_ms' ? $all : $rows->pluck($metric));
            $vitals[$metric] = ['value' => $value, 'status' => self::vitalStatus($metric, $value), 'samples' => ($metric === 'inp_ms' ? $all : $rows->pluck($metric))->filter(fn ($v) => $v !== null)->count()];
        }

        $byDevice = $rows->groupBy('device')->map(fn ($g) => $this->p75($g->pluck('lcp_ms')))->filter(fn ($v) => $v !== null)->sortDesc();
        $slowPages = $rows->groupBy('path')
            ->map(fn ($g, $path) => ['path' => $path, 'lcp' => $this->p75($g->pluck('lcp_ms')), 'samples' => $g->whereNotNull('lcp_ms')->count()])
            ->filter(fn ($r) => $r['lcp'] !== null && $r['samples'] >= 3)
            ->sortByDesc('lcp')->take(8)->values();

        $api = DB::table('api_metrics')->whereBetween('day', [$p['start']->toDateString(), $p['end']->toDateString()])
            ->select('route', DB::raw('SUM(hits) as hits'), DB::raw('SUM(errors) as errors'), DB::raw('SUM(total_ms) as total'), DB::raw('MAX(max_ms) as max'))
            ->groupBy('route')->orderByDesc(DB::raw('SUM(total_ms) / GREATEST(SUM(hits), 1)'))->limit(12)->get()
            ->map(fn ($r) => ['route' => $r->route, 'hits' => (int) $r->hits, 'avg' => (int) round($r->total / max(1, $r->hits)), 'max' => (int) $r->max, 'errors' => (int) $r->errors]);

        return compact('vitals', 'byDevice', 'slowPages', 'api');
    }

    /**
     * Histogrammes : visites selon l'heure de la journée et le jour de la semaine.
     *
     * @return array{hours: list<array{label: string, title: string, values: list<int>}>, weekdays: list<array{label: string, title: string, values: list<int>}>}
     */
    private function rhythm(array $p): array
    {
        $visitKey = DB::raw("COUNT(DISTINCT CONCAT(visited_on, '|', visitor_hash)) as n");
        $byHour = $this->views($p['start'], $p['end'])->select(DB::raw('HOUR(created_at) as h'), $visitKey)->groupBy('h')->pluck('n', 'h');
        $hours = [];
        for ($h = 0; $h < 24; $h++) {
            $hours[] = ['label' => (string) $h, 'title' => sprintf('%d h - %d h', $h, $h + 1), 'values' => [(int) ($byHour[$h] ?? 0)]];
        }

        // DAYOFWEEK : 1 = dimanche ... 7 = samedi ; affichage du lundi au dimanche
        $byDay = $this->views($p['start'], $p['end'])->select(DB::raw('DAYOFWEEK(visited_on) as d'), $visitKey)->groupBy('d')->pluck('n', 'd');
        $names = [2 => 'Lundi', 3 => 'Mardi', 4 => 'Mercredi', 5 => 'Jeudi', 6 => 'Vendredi', 7 => 'Samedi', 1 => 'Dimanche'];
        $weekdays = [];
        foreach ($names as $d => $name) {
            $weekdays[] = ['label' => mb_substr($name, 0, 3).'.', 'title' => $name, 'values' => [(int) ($byDay[$d] ?? 0)]];
        }

        return compact('hours', 'weekdays');
    }

    /**
     * Histogramme de la vitesse d'affichage (LCP) à l'arrivée sur le site.
     *
     * @return list<array{label: string, title: string, values: list<int>}>
     */
    private function speedHistogram(array $p): array
    {
        $values = $this->views($p['start'], $p['end'])->where('is_landing', true)->whereNotNull('lcp_ms')->pluck('lcp_ms');
        $buckets = [
            ['moins de 1 s', 0, 1000], ['1 - 2,5 s', 1000, 2500], ['2,5 - 4 s', 2500, 4000], ['4 - 6 s', 4000, 6000], ['plus de 6 s', 6000, PHP_INT_MAX],
        ];

        return array_map(fn ($b) => [
            'label' => $b[0],
            'title' => 'Affichage en '.$b[0],
            'values' => [$values->filter(fn ($v) => $v >= $b[1] && $v < $b[2])->count()],
        ], $buckets);
    }

    public function index(Request $request): View
    {
        $p = $this->period($request);
        $views = fn () => $this->views($p['start'], $p['end']);

        $topPaths = $this->ranking($views(), 'path', 10);
        $titles = $this->pageTitles(collect($topPaths)->pluck('label')->map(fn ($l) => $l === 'Accueil' ? '' : $l));
        $topPages = array_map(fn ($r) => ['label' => $titles[$r['label'] === 'Accueil' ? '' : $r['label']] ?? '/'.$r['label'], 'path' => $r['label'] === 'Accueil' ? '' : $r['label'], 'value' => $r['value']], $topPaths);

        $searches = $this->events($p['start'], $p['end'], 'search');
        $quickExits = $this->events($p['start'], $p['end'], 'quick_exit')->count();

        return view('admin.stats.index', [
            'p' => $p,
            'totals' => $this->totals($p['start'], $p['end']),
            'previous' => $this->totals($p['prevStart'], $p['prevEnd']),
            'trend' => $this->trend($p),
            'topPages' => $topPages,
            'sources' => $this->ranking($views(), 'source', 4, ['direct' => 'Accès direct ou favori', 'search' => 'Moteurs de recherche', 'social' => 'Réseaux sociaux et messageries', 'site' => 'Autres sites']),
            'referrers' => $this->ranking($views()->whereNotNull('referrer_host'), 'referrer_host', 8),
            'devices' => $this->ranking($views(), 'device', 3, ['mobile' => 'Téléphone', 'tablet' => 'Tablette', 'desktop' => 'Ordinateur']),
            'browsers' => $this->ranking($views(), 'browser', 6),
            'systems' => $this->ranking($views(), 'os', 6),
            'languages' => $this->ranking($views(), 'lang', 2, ['fr' => 'Français', 'en' => 'Anglais']),
            'searches' => $this->ranking((clone $searches), 'label', 10),
            'emptySearches' => $this->ranking((clone $searches)->where('value', 0), 'label', 8),
            'downloads' => $this->ranking($this->events($p['start'], $p['end'], 'download'), 'label', 8),
            'outbound' => $this->ranking($this->events($p['start'], $p['end'], 'outbound'), 'label', 8),
            'notFound' => $this->ranking($this->events($p['start'], $p['end'], 'not_found'), 'label', 8),
            'quickExits' => $quickExits,
            'forms' => [
                ['label' => 'Idées de projet', 'value' => ProjectIdea::whereBetween('created_at', [$p['start'], $p['end']])->count()],
                ['label' => 'Candidatures membres / bénévoles', 'value' => Membership::whereBetween('created_at', [$p['start'], $p['end']])->count()],
                ['label' => "Inscriptions à la lettre d'information", 'value' => NewsletterSubscriber::whereBetween('created_at', [$p['start'], $p['end']])->count()],
            ],
            'perf' => $this->performance($p),
            'rhythm' => $this->rhythm($p),
            'speed' => $this->speedHistogram($p),
            'years' => range(max(2025, (int) (PageView::min('visited_on') ? substr((string) PageView::min('visited_on'), 0, 4) : now()->year)), now()->year),
        ]);
    }

    /** Export CSV de la période : une ligne par jour */
    public function export(Request $request): StreamedResponse
    {
        $p = $this->period($request);
        $rows = $this->views($p['start'], $p['end'])
            ->select('visited_on', DB::raw('COUNT(*) as views'), DB::raw('COUNT(DISTINCT visitor_hash) as visits'))
            ->groupBy('visited_on')->orderBy('visited_on')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Pages vues', 'Visites'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [CarbonImmutable::parse($r->visited_on)->toDateString(), $r->views, $r->visits], ';');
            }
            fclose($out);
        }, 'statistiques-'.$p['start']->toDateString().'-'.$p['end']->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
