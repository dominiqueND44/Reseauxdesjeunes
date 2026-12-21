<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Temps de réponse de l'API lue par le site, cumulés par jour et par route (statistiques « Performance »).
 * L'écriture se fait après l'envoi de la réponse (terminate) : le visiteur n'attend pas.
 */
class RecordApiTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('api_started_at', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $start = $request->attributes->get('api_started_at');
        $route = $request->route()?->uri();
        // Mesures d'audience et requêtes sans route (404) : non comptées
        if (! $start || ! $route || str_starts_with($route, 'api/stats/')) {
            return;
        }

        $ms = (int) round((microtime(true) - $start) * 1000);
        $error = $response->getStatusCode() >= 500 ? 1 : 0;
        $key = ['day' => now()->toDateString(), 'route' => substr($route, 0, 120)];

        try {
            DB::table('api_metrics')->insertOrIgnore([$key + ['hits' => 0, 'errors' => 0, 'total_ms' => 0, 'max_ms' => 0]]);
            DB::table('api_metrics')->where($key)->update([
                'hits' => DB::raw('hits + 1'),
                'errors' => DB::raw('errors + '.$error),
                'total_ms' => DB::raw('total_ms + '.$ms),
                'max_ms' => DB::raw('GREATEST(max_ms, '.$ms.')'),
            ]);
        } catch (\Throwable $e) {
            // Une mesure perdue ne doit jamais casser l'API
            Log::warning('Mesure du temps de réponse impossible : '.$e->getMessage());
        }
    }
}
