<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\SiteEvent;
use App\Models\User;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Mesure d'audience sans cookie (API) et écran « Statistiques » de l'administration.
 */
class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    /** Envoi comme navigator.sendBeacon : JSON en text/plain */
    private function beacon(string $route, array $body, string $agent = self::CHROME, string $ip = '196.1.2.3'): TestResponse
    {
        return $this->call('POST', "/api/stats/$route", [], [], [], [
            'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
            'HTTP_USER_AGENT' => $agent,
            'REMOTE_ADDR' => $ip,
        ], json_encode($body));
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin-stats@example.org', 'password' => 'MotDePasse2026', 'role' => 'admin', 'active' => true]);
    }

    public function test_page_view_is_recorded_without_personal_data(): void
    {
        $id = (string) Str::uuid();
        $this->beacon('view', [
            'id' => $id, 'path' => '/fr/le-reseau/qui-sommes-nous?x=1', 'lang' => 'fr', 'width' => 390,
            'referrer' => 'https://www.google.sn/', 'landing' => true,
        ], self::IPHONE)->assertNoContent();

        $view = PageView::firstWhere('view_id', $id);
        $this->assertSame('le-reseau/qui-sommes-nous', $view->path);
        $this->assertSame('search', $view->source);
        $this->assertSame('google.sn', $view->referrer_host);
        $this->assertSame('mobile', $view->device);
        $this->assertSame('Safari', $view->browser);
        $this->assertSame('iOS', $view->os);
        $this->assertTrue($view->is_landing);
        $this->assertSame(64, strlen($view->visitor_hash));
        $this->assertStringNotContainsString('196.1.2.3', json_encode($view->getAttributes()));

        // Même identifiant envoyé deux fois : une seule ligne
        $this->beacon('view', ['id' => $id, 'path' => 'contact', 'lang' => 'fr'])->assertNoContent();
        $this->assertSame(1, PageView::count());
    }

    public function test_bots_and_invalid_payloads_are_ignored(): void
    {
        $this->beacon('view', ['id' => (string) Str::uuid(), 'path' => ''], 'Googlebot/2.1 (+http://www.google.com/bot.html)')->assertNoContent();
        $this->beacon('view', ['id' => 'pas-un-uuid', 'path' => ''])->assertNoContent();
        $this->beacon('event', ['type' => 'inconnu', 'label' => 'x'])->assertNoContent();
        $this->assertSame(0, PageView::count());
        $this->assertSame(0, SiteEvent::count());
    }

    public function test_leave_completes_only_the_same_visitors_view(): void
    {
        $id = (string) Str::uuid();
        $this->beacon('view', ['id' => $id, 'path' => '', 'lang' => 'en', 'landing' => true]);

        // Un autre visiteur (autre IP) ne peut pas modifier cette page vue
        $this->beacon('leave', ['id' => $id, 'lcp' => 99999], self::CHROME, '41.82.0.1')->assertNoContent();
        $this->assertNull(PageView::first()->lcp_ms);

        $this->beacon('leave', ['id' => $id, 'ttfb' => 210.6, 'fcp' => 900, 'lcp' => 1800, 'cls' => 0.04, 'inp' => 120, 'duration' => 45000])->assertNoContent();
        $view = PageView::first();
        $this->assertSame([211, 900, 1800, 120, 45000], [$view->ttfb_ms, $view->fcp_ms, $view->lcp_ms, $view->inp_ms, $view->duration_ms]);
        $this->assertEqualsWithDelta(0.04, $view->cls, 0.0001);
    }

    public function test_events_are_recorded(): void
    {
        $this->beacon('event', ['type' => 'search', 'label' => '  Mariage   Précoce ', 'value' => 0, 'path' => 'recherche', 'lang' => 'fr'])->assertNoContent();
        $this->beacon('event', ['type' => 'download', 'label' => 'https://api.example.org/storage/documents/rapport.pdf?v=2', 'path' => 'ressources/documents', 'lang' => 'fr']);
        $this->beacon('event', ['type' => 'quick_exit', 'path' => 'besoin-d-aide', 'lang' => 'fr']);

        $this->assertSame(['mariage précoce', 0], [SiteEvent::firstWhere('type', 'search')->label, SiteEvent::firstWhere('type', 'search')->value]);
        $this->assertSame('https://api.example.org/storage/documents/rapport.pdf', SiteEvent::firstWhere('type', 'download')->label);
        $this->assertSame(1, SiteEvent::where('type', 'quick_exit')->count());
    }

    public function test_source_classification(): void
    {
        $this->assertSame(['direct', null], Visitor::source(null));
        $this->assertSame(['direct', null], Visitor::source('https://www.reseau.org/fr', 'reseau.org'));
        $this->assertSame(['search', 'bing.com'], Visitor::source('https://www.bing.com/search?q=x'));
        $this->assertSame(['social', 'l.facebook.com'], Visitor::source('https://l.facebook.com/'));
        $this->assertSame(['social', 't.co'], Visitor::source('https://t.co/abc'));
        $this->assertSame(['site', 'planet.com'], Visitor::source('https://planet.com/article'));
    }

    public function test_api_response_times_are_recorded(): void
    {
        $this->getJson('/api/pages/accueil')->assertOk();
        $this->getJson('/api/pages/accueil')->assertOk();
        $this->beacon('view', ['id' => (string) Str::uuid(), 'path' => '']);

        $row = DB::table('api_metrics')->where('route', 'api/pages/{slug}')->first();
        $this->assertSame(2, (int) $row->hits);
        $this->assertSame(0, (int) $row->errors);
        $this->assertSame(0, DB::table('api_metrics')->where('route', 'like', 'api/stats/%')->count());
    }

    public function test_statistics_screen(): void
    {
        $today = now()->toDateString();
        $hashes = [str_repeat('a', 64), str_repeat('b', 64)];
        foreach ([[$hashes[0], ''], [$hashes[0], 'contact'], [$hashes[1], '']] as $i => [$hash, $path]) {
            PageView::create([
                'view_id' => (string) Str::uuid(), 'visited_on' => $today, 'path' => $path, 'lang' => 'fr', 'source' => $i ? 'direct' : 'social',
                'device' => 'mobile', 'browser' => 'Chrome', 'os' => 'Android', 'visitor_hash' => $hash, 'is_landing' => $path === '',
                'lcp_ms' => 2100, 'ttfb_ms' => 300, 'duration_ms' => 30000,
            ]);
        }
        SiteEvent::create(['occurred_on' => $today, 'type' => 'search', 'label' => 'excision', 'value' => 0, 'lang' => 'fr', 'visitor_hash' => $hashes[0]]);

        $this->actingAs($this->admin());
        $response = $this->get('/admin/statistiques')->assertOk();
        $response->assertSee('Évolution de la fréquentation')->assertSee('Recherches sans résultat')->assertSee('excision')->assertSee('Réseaux sociaux et messageries')->assertSee("Visites selon l'heure", false)->assertSee("Vitesse d'affichage", false);
        $this->assertSame(3, $response->viewData('totals')['views']);
        $this->assertSame(2, $response->viewData('totals')['visits']);
        $this->assertSame(50.0, (float) $response->viewData('totals')['bounce']);
        $this->assertSame('good', $response->viewData('perf')['vitals']['lcp_ms']['status']);

        foreach (['periode=annee&annee='.now()->year, 'periode=trimestre&trimestre=1&annee='.now()->year, 'periode=7j', 'periode=30j'] as $q) {
            $this->get("/admin/statistiques?$q")->assertOk();
        }
        $this->assertCount(12, $this->get('/admin/statistiques?periode=annee&annee='.now()->year)->viewData('trend'));

        $csv = $this->get('/admin/statistiques/export?periode=7j')->assertOk()->streamedContent();
        $this->assertStringContainsString("$today;3;2", $csv);
        $this->get('/admin')->assertOk()->assertSee('Visites ce mois-ci');
    }

    public function test_statistics_are_reserved_to_admin_and_communication(): void
    {
        $this->actingAs(User::create(['name' => 'Rédac', 'email' => 'redac-stats@example.org', 'password' => 'MotDePasse2026', 'role' => 'redacteur', 'active' => true]));
        $this->get('/admin/statistiques')->assertForbidden();
    }

    public function test_old_statistics_are_pruned(): void
    {
        $old = now()->subMonths(30)->toDateString();
        PageView::create(['view_id' => (string) Str::uuid(), 'visited_on' => $old, 'path' => '', 'lang' => 'fr', 'source' => 'direct', 'device' => 'desktop', 'browser' => 'Chrome', 'os' => 'Windows', 'visitor_hash' => str_repeat('c', 64)]);
        PageView::create(['view_id' => (string) Str::uuid(), 'visited_on' => now()->toDateString(), 'path' => '', 'lang' => 'fr', 'source' => 'direct', 'device' => 'desktop', 'browser' => 'Chrome', 'os' => 'Windows', 'visitor_hash' => str_repeat('d', 64)]);
        SiteEvent::create(['occurred_on' => $old, 'type' => 'search', 'label' => 'x', 'lang' => 'fr', 'visitor_hash' => str_repeat('c', 64)]);

        $this->artisan('stats:prune')->assertSuccessful();
        $this->assertSame(1, PageView::count());
        $this->assertSame(0, SiteEvent::count());
    }
}
