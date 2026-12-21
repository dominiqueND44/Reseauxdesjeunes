<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PageView;
use App\Models\SiteEvent;
use App\Support\Lang;
use App\Support\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Mesure d'audience du site public, sans cookie (voir App\Support\Visitor).
 * Le site envoie ses mesures avec navigator.sendBeacon : corps JSON en text/plain, réponse 204 sans contenu.
 */
class StatsController extends Controller
{
    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        $data = json_decode((string) $request->getContent(), true);

        return is_array($data) ? $data : $request->all();
    }

    private function cleanPath(mixed $path): string
    {
        $path = trim((string) $path);
        $path = (string) preg_replace('#[?\#].*$#', '', $path);
        $path = trim((string) preg_replace('#^/?(fr|en)(/|$)#', '', ltrim($path, '/')), '/');

        return Str::limit($path, 180, '');
    }

    private function cleanLang(mixed $lang): string
    {
        return in_array($lang, Lang::SUPPORTED, true) ? $lang : Lang::DEFAULT;
    }

    /** Entier positif borné, ou null */
    private function metric(mixed $value, int $max): ?int
    {
        return is_numeric($value) && $value >= 0 ? (int) min(round((float) $value), $max) : null;
    }

    private function noContent(): Response
    {
        return response()->noContent();
    }

    /** POST /stats/view : page affichée */
    public function view(Request $request): Response
    {
        $visitor = new Visitor($request);
        $data = $this->payload($request);
        $id = (string) ($data['id'] ?? '');
        if ($visitor->isBot() || ! Str::isUuid($id)) {
            return $this->noContent();
        }

        [$source, $referrerHost] = Visitor::source(
            is_string($data['referrer'] ?? null) ? $data['referrer'] : null,
            parse_url((string) config('rjpamgf.front_url'), PHP_URL_HOST) ?: null,
        );

        PageView::insertOrIgnore([[
            'view_id' => $id,
            'visited_on' => now()->toDateString(),
            'path' => $this->cleanPath($data['path'] ?? ''),
            'lang' => $this->cleanLang($data['lang'] ?? null),
            'source' => $source,
            'referrer_host' => $referrerHost ? Str::limit($referrerHost, 180, '') : null,
            'device' => $visitor->device($this->metric($data['width'] ?? null, 10000)),
            'browser' => $visitor->browser(),
            'os' => $visitor->os(),
            'visitor_hash' => $visitor->hash(),
            'is_landing' => (bool) ($data['landing'] ?? false),
            'created_at' => now(),
        ]]);

        return $this->noContent();
    }

    /** POST /stats/leave : performances et temps passé, envoyés quand on quitte la page */
    public function leave(Request $request): Response
    {
        $visitor = new Visitor($request);
        $data = $this->payload($request);
        $id = (string) ($data['id'] ?? '');
        if ($visitor->isBot() || ! Str::isUuid($id)) {
            return $this->noContent();
        }

        $cls = is_numeric($data['cls'] ?? null) && $data['cls'] >= 0 ? min((float) $data['cls'], 10) : null;
        $values = array_filter([
            'ttfb_ms' => $this->metric($data['ttfb'] ?? null, 120000),
            'fcp_ms' => $this->metric($data['fcp'] ?? null, 120000),
            'lcp_ms' => $this->metric($data['lcp'] ?? null, 120000),
            'inp_ms' => $this->metric($data['inp'] ?? null, 60000),
            'duration_ms' => $this->metric($data['duration'] ?? null, 4 * 3600 * 1000),
            'cls' => $cls,
        ], fn ($v) => $v !== null);

        // Seul le même visiteur, le même jour, peut compléter sa page vue
        if ($values) {
            PageView::where('view_id', $id)->where('visitor_hash', $visitor->hash())->update($values);
        }

        return $this->noContent();
    }

    /** POST /stats/event : recherche, téléchargement, lien sortant, sortie rapide, page introuvable */
    public function event(Request $request): Response
    {
        $visitor = new Visitor($request);
        $data = $this->payload($request);
        $type = $data['type'] ?? null;
        if ($visitor->isBot() || ! in_array($type, SiteEvent::TYPES, true)) {
            return $this->noContent();
        }

        // La recherche est enregistrée en minuscules ; les liens sans leurs paramètres
        $label = trim((string) ($data['label'] ?? ''));
        $label = $type === 'search' ? Str::lower(Str::squish($label)) : (string) preg_replace('/[?#].*$/', '', $label);

        SiteEvent::create([
            'occurred_on' => now()->toDateString(),
            'type' => $type,
            'label' => $label !== '' ? Str::limit($label, 180, '') : null,
            'value' => $this->metric($data['value'] ?? null, 1000000),
            'path' => $this->cleanPath($data['path'] ?? ''),
            'lang' => $this->cleanLang($data['lang'] ?? null),
            'visitor_hash' => $visitor->hash(),
        ]);

        return $this->noContent();
    }
}
