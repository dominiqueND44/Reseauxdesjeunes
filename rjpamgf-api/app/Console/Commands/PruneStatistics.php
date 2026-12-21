<?php

namespace App\Console\Commands;

use App\Models\PageView;
use App\Models\SiteEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Supprime les mesures d'audience détaillées au-delà de la durée de conservation (25 mois par défaut) */
#[Signature('stats:prune {--months=25 : Durée de conservation en mois}')]
#[Description('Supprime les statistiques de fréquentation plus anciennes que la durée de conservation')]
class PruneStatistics extends Command
{
    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $before = now()->subMonths($months)->startOfMonth()->toDateString();

        $views = PageView::where('visited_on', '<', $before)->delete();
        $events = SiteEvent::where('occurred_on', '<', $before)->delete();
        $metrics = DB::table('api_metrics')->where('day', '<', $before)->delete();

        $this->info("Statistiques avant le $before supprimées : $views pages vues, $events actions, $metrics lignes de performance.");

        return self::SUCCESS;
    }
}
