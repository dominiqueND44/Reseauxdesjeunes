<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Description anonyme d'un visiteur du site public, pour les statistiques.
 * Aucune adresse IP n'est conservée : l'empreinte (IP + navigateur + jour + clé de l'application)
 * est hachée et change chaque jour, ce qui permet de compter les visites sans suivre une personne.
 */
class Visitor
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|headless|lighthouse|preview|curl|wget|python|monitor|uptime/i';

    /** Moteurs de recherche, toutes extensions (google.sn, google.fr...) */
    private const SEARCH_ENGINES = '/(^|\.)(google|bing|duckduckgo|yahoo|qwant|ecosia|yandex|baidu)\.[a-z.]+$|^search\.brave\.com$/';

    /** Réseaux sociaux et messageries, domaines exacts */
    private const SOCIAL = '/(^|\.)(facebook|fb|instagram|linkedin|twitter|whatsapp|youtube|tiktok|telegram|snapchat)\.[a-z.]+$|^(t\.co|x\.com|lnkd\.in|wa\.me|youtu\.be)$/';

    public function __construct(private Request $request) {}

    public function isBot(): bool
    {
        $agent = (string) $this->request->userAgent();

        return $agent === '' || preg_match(self::BOTS, $agent) === 1;
    }

    public function hash(): string
    {
        return hash('sha256', implode('|', [
            $this->request->ip(), $this->request->userAgent(), now()->toDateString(), config('app.key'),
        ]));
    }

    /** mobile | tablet | desktop, d'après la largeur d'écran envoyée par le site (sinon le navigateur) */
    public function device(?int $screenWidth): string
    {
        if ($screenWidth !== null && $screenWidth > 0) {
            return $screenWidth < 768 ? 'mobile' : ($screenWidth < 1100 ? 'tablet' : 'desktop');
        }
        $agent = (string) $this->request->userAgent();

        return preg_match('/ipad|tablet/i', $agent) ? 'tablet' : (preg_match('/mobi|android|iphone/i', $agent) ? 'mobile' : 'desktop');
    }

    public function browser(): string
    {
        $agent = (string) $this->request->userAgent();

        return match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Autre',
        };
    }

    public function os(): string
    {
        $agent = (string) $this->request->userAgent();

        return match (true) {
            (bool) preg_match('/android/i', $agent) => 'Android',
            (bool) preg_match('/iphone|ipad|ipod/i', $agent) => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Autre',
        };
    }

    /**
     * Provenance d'après le site précédent : direct | search | social | site (autre site).
     *
     * @return array{0: string, 1: ?string} [source, domaine du site précédent]
     */
    public static function source(?string $referrer, ?string $ownHost = null): array
    {
        $host = $referrer ? Str::lower((string) parse_url($referrer, PHP_URL_HOST)) : '';
        $host = (string) preg_replace('/^www\./', '', $host);
        if ($host === '' || ($ownHost && $host === Str::lower((string) preg_replace('/^www\./', '', $ownHost)))) {
            return ['direct', null];
        }
        if (preg_match(self::SEARCH_ENGINES, $host)) {
            return ['search', $host];
        }
        if (preg_match(self::SOCIAL, $host)) {
            return ['social', $host];
        }

        return ['site', $host];
    }
}
