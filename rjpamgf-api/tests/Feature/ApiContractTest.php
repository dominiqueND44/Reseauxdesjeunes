<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\PageBlock;
use App\Models\Project;
use App\Models\ProjectIdea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Compare chaque route avec les exemples JSON du contrat (mêmes clés, mêmes types).
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Clés dont la valeur peut être null ou une chaîne / un objet selon le contenu */
    private const NULLABLE = ['image', 'logo', 'url', 'region', 'zone', 'focalPoint', 'suffix', 'photo', 'primary', 'secondary', 'badge', 'description', 'excerpt', 'eyebrow'];

    private function assertShape(mixed $expected, mixed $actual, string $path = '$'): void
    {
        $key = (string) last(explode('.', $path));

        if ($expected === null || in_array($key, self::NULLABLE, true) && $actual === null) {
            if ($expected === null) {
                $this->assertTrue($actual === null || is_string($actual) || is_array($actual), "$path : null ou valeur attendue");
            }

            return;
        }

        if (is_array($expected) && array_is_list($expected)) {
            $this->assertIsArray($actual, "$path : tableau attendu");
            $this->assertTrue(array_is_list($actual), "$path : liste attendue");
            if ($expected !== [] && $actual !== []) {
                foreach ($actual as $i => $item) {
                    $this->assertShape($expected[0], $item, "$path.$i");
                }
            }

            return;
        }

        if (is_array($expected)) {
            $this->assertIsArray($actual, "$path : objet attendu");
            $optional = ['children'];
            $missing = array_diff(array_keys($expected), array_keys($actual), $optional);
            $this->assertSame([], array_values($missing), "$path : clés manquantes");
            $extra = array_diff(array_keys($actual), array_keys($expected), $optional);
            $this->assertSame([], array_values($extra), "$path : clés en trop");
            foreach ($expected as $k => $v) {
                if (array_key_exists($k, $actual)) {
                    $this->assertShape($v, $actual[$k], "$path.$k");
                }
            }

            return;
        }

        $type = get_debug_type($expected);
        $this->assertSame($type, get_debug_type($actual), "$path : type $type attendu");
    }

    public function test_settings(): void
    {
        $json = $this->getJson('/api/settings?lang=fr')->assertOk()->json();

        $this->assertShape([
            'site' => ['name' => 'RJPAMGF/ME', 'fullName' => '…', 'slogan' => '…'],
            'contact' => ['address' => '…', 'phone' => '…', 'email' => '…', 'whatsapp' => '221775790119'],
            'socials' => [['network' => 'facebook', 'label' => 'Facebook', 'url' => 'https://…']],
            'menu' => [['label' => 'Accueil', 'path' => '', 'children' => [['label' => '…', 'path' => '…']]]],
            'banners' => ['default' => null, 'le-reseau' => null, 'nos-actions' => null, 'actualites' => null, 'ressources' => null, 's-engager' => null, 'contact' => null, 'besoin-d-aide' => null, 'opacity' => 20],
            'footer' => [
                'about' => '…', 'ctaTitle' => null, 'ctaButton' => ['label' => '…', 'path' => '…'], 'logo' => null,
                'linksTitle' => '…', 'links' => [], 'contactTitle' => '…', 'followTitle' => '…',
                'help' => ['label' => '…', 'path' => '…'], 'copyright' => '…', 'legalLinks' => [['label' => '…', 'path' => '…']],
            ],
            'help' => ['quickExitUrl' => 'https://…'],
            'press' => ['name' => null, 'email' => null, 'phone' => null],
            'seo' => ['defaultImage' => null],
        ], $json);

        $this->assertMatchesRegularExpression('/^\d+$/', $json['contact']['whatsapp']);
        $this->assertSame('', $json['menu'][0]['path']);
        $this->assertSame('le-reseau/qui-sommes-nous', $json['menu'][1]['children'][0]['path']);
        $this->assertCount(7, $json['menu']);
        $this->assertSame(['facebook', 'instagram', 'x', 'linkedin'], array_column($json['socials'], 'network'));
    }

    public function test_settings_in_english(): void
    {
        $json = $this->getJson('/api/settings?lang=en')->assertOk()->json();
        $this->assertSame('Home', $json['menu'][0]['label']);
        $this->assertSame('With young people, for a Senegal free of child marriage and FGM', $json['site']['slogan']);
    }

    public function test_home_page_blocks(): void
    {
        $json = $this->getJson('/api/pages/accueil?lang=fr')->assertOk()->json();

        $this->assertShape([
            'slug' => 'accueil', 'path' => '',
            'hero' => ['eyebrow' => null, 'title' => '…', 'text' => null, 'image' => null],
            'seo' => ['title' => '…', 'description' => '…', 'image' => null],
            'blocks' => [],
        ], $json);
        $this->assertSame(
            ['hero', 'partners', 'values', 'key_figures', 'domains', 'featured_projects', 'map', 'latest_news', 'president', 'social_feed', 'project_idea', 'newsletter'],
            array_column($json['blocks'], 'type')
        );

        $byType = collect($json['blocks'])->keyBy('type');
        foreach ($json['blocks'] as $b) {
            $this->assertShape(['id' => 'b1', 'type' => 'hero', 'visible' => true, 'data' => $b['data']], $b);
        }

        $this->assertShape([
            'eyebrow' => '…', 'title' => '…', 'highlight' => '…', 'text' => '…',
            'primary' => ['label' => '…', 'path' => '…'], 'secondary' => ['label' => '…', 'path' => '…'],
            'image' => null, 'imageAlt' => '', 'badge' => ['value' => '2030', 'text' => '…'],
        ], $byType['hero']['data']);
        $this->assertStringContainsString($byType['hero']['data']['highlight'], $byType['hero']['data']['title']);

        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'text' => '…', 'objectivesTitle' => '…', 'objectives' => [['text' => '…']], 'items' => [['icon' => 'people', 'image' => null, 'imageAlt' => '', 'title' => '…', 'text' => '…']]], $byType['values']['data']);
        $this->assertShape(['title' => '…', 'items' => [['value' => 14, 'label' => '…', 'suffix' => null]]], $byType['key_figures']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'text' => '…', 'limit' => 3], $byType['latest_news']['data']);
        $this->assertShape(['title' => '…', 'text' => '…'], $byType['domains']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'text' => '…'], $byType['featured_projects']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'text' => '…'], $byType['map']['data']);
        $this->assertShape(['eyebrow' => '…', 'name' => '…', 'role' => '…', 'quote' => '…', 'photo' => null], $byType['president']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'limit' => 6], $byType['social_feed']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…'], $byType['partners']['data']);
        $this->assertShape(['eyebrow' => '…', 'title' => '…', 'text' => '…', 'success' => '…'], $byType['project_idea']['data']);
        $this->assertShape(['title' => '…', 'text' => '…', 'success' => '…'], $byType['newsletter']['data']);
    }

    public function test_hidden_block_is_not_returned(): void
    {
        PageBlock::where('type', 'partners')->update(['visible' => false]);
        $types = array_column($this->getJson('/api/pages/accueil')->json('blocks'), 'type');
        $this->assertNotContains('partners', $types);
    }

    public function test_unknown_page_returns_json_404(): void
    {
        $this->getJson('/api/pages/inconnue')->assertNotFound()->assertHeader('content-type', 'application/json');
    }

    public function test_news(): void
    {
        $json = $this->getJson('/api/news?limit=3&lang=fr')->assertOk()->json();
        $this->assertCount(3, $json);
        $this->assertShape([[
            'slug' => '6-fevrier-tolerance-zero', 'title' => '…', 'excerpt' => '…', 'date' => '2026-02-06',
            'category' => 'Événements', 'region' => 'Kolda', 'tone' => 'red', 'image' => null,
        ]], $json);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $json[0]['date']);
        $this->assertGreaterThanOrEqual($json[1]['date'], $json[0]['date']);
        $this->assertSame(2, count($this->getJson('/api/news?limit=2')->json()));
    }

    public function test_draft_and_future_news_are_hidden(): void
    {
        News::where('slug', 'points-focaux-formation')->update(['status' => 'draft']);
        News::where('slug', 'dambe-fund-sedhiou-kolda')->update(['date' => now()->addMonth()->toDateString()]);
        $this->assertSame(['6-fevrier-tolerance-zero'], array_column($this->getJson('/api/news')->json(), 'slug'));
    }

    public function test_news_category_filter(): void
    {
        $json = $this->getJson('/api/news?category=formations&lang=fr')->assertOk()->json();
        $this->assertSame(['points-focaux-formation'], array_column($json, 'slug'));
        $this->assertSame('Formations', $json[0]['category']);

        $this->assertSame([], $this->getJson('/api/news?category=portraits')->json());
        // Clé inconnue : ignorée, comme sans filtre
        $this->assertCount(3, $this->getJson('/api/news?category=inconnue')->json());
    }

    public function test_news_region_filter(): void
    {
        $json = $this->getJson('/api/news?region=kolda&lang=fr')->assertOk()->json();
        $this->assertSame(['6-fevrier-tolerance-zero'], array_column($json, 'slug'));
        $this->assertSame('Kolda', $json[0]['region']);

        $this->assertSame([], $this->getJson('/api/news?region=matam')->json());
        $this->assertSame([], $this->getJson('/api/news?region=kolda&category=formations')->json());
        $this->assertCount(3, $this->getJson('/api/news?region=inconnue')->json());

        // Une actualité non publiée reste masquée avec le filtre
        News::where('slug', '6-fevrier-tolerance-zero')->update(['status' => 'draft']);
        $this->assertSame([], $this->getJson('/api/news?region=kolda')->json());
    }

    public function test_projects_status_filter(): void
    {
        Project::where('slug', 'amplifychange')->update(['status' => 'realise']);

        $done = array_column($this->getJson('/api/projects?status=realise')->assertOk()->json(), 'status');
        $this->assertNotEmpty($done);
        $this->assertSame(['realise'], array_values(array_unique($done)));

        $featuredDone = $this->getJson('/api/projects?status=realise&featured=1')->json();
        $this->assertSame(['amplifychange'], array_column($featuredDone, 'slug'));

        $featuredOngoing = array_column($this->getJson('/api/projects?status=en-cours&featured=1')->json(), 'slug');
        $this->assertSame(['dambe-funds-sahel', 'voix-essentielles'], $featuredOngoing);

        $all = count($this->getJson('/api/projects')->json());
        $this->assertSame($all, count($this->getJson('/api/projects?status=inconnu')->json()));
    }

    public function test_detail_routes_return_json_404(): void
    {
        $this->getJson('/api/news/6-fevrier-tolerance-zero')->assertOk()->assertJsonPath('slug', '6-fevrier-tolerance-zero');
        $this->getJson('/api/projects/dambe-funds-sahel')->assertOk()->assertJsonPath('slug', 'dambe-funds-sahel');
        $this->getJson('/api/domains/egalite-des-genres')->assertOk()->assertJsonPath('slug', 'egalite-des-genres');
        $this->getJson('/api/regions/kolda')->assertOk()->assertJsonPath('slug', 'kolda');

        foreach (['/api/news/inconnue', '/api/projects/inconnu', '/api/domains/inconnu', '/api/regions/inconnue'] as $url) {
            $this->getJson($url)->assertNotFound()->assertHeader('content-type', 'application/json');
        }

        // Non publiés ou masqués : 404
        News::where('slug', '6-fevrier-tolerance-zero')->update(['status' => 'pending']);
        News::where('slug', 'points-focaux-formation')->update(['date' => now()->addMonth()->toDateString()]);
        Project::where('slug', 'dambe-funds-sahel')->update(['visible' => false]);
        Domain::where('slug', 'egalite-des-genres')->update(['visible' => false]);

        foreach (['/api/news/6-fevrier-tolerance-zero', '/api/news/points-focaux-formation', '/api/projects/dambe-funds-sahel', '/api/domains/egalite-des-genres'] as $url) {
            $this->getJson($url)->assertNotFound()->assertHeader('content-type', 'application/json');
        }
    }

    public function test_domains(): void
    {
        $json = $this->getJson('/api/domains?lang=fr')->assertOk()->json();
        $this->assertCount(12, $json);
        $this->assertShape([['slug' => 'egalite-des-genres', 'icon' => 'balance', 'title' => 'Égalité des genres']], $json);
        $this->assertSame('Gender equality', $this->getJson('/api/domains?lang=en')->json('0.title'));
    }

    public function test_featured_projects(): void
    {
        $json = $this->getJson('/api/projects?featured=1&limit=3&lang=fr')->assertOk()->json();
        $this->assertCount(3, $json);
        $this->assertShape([[
            'slug' => 'dambe-funds-sahel', 'title' => '…', 'donor' => '…', 'zone' => 'Sédhiou, Kolda',
            'status' => 'en-cours', 'summary' => '…', 'tone' => 'green', 'image' => null,
        ]], $json);
        $this->assertContains($json[0]['status'], ['en-cours', 'realise']);

        Project::where('slug', 'amplifychange')->update(['featured' => false]);
        $this->assertNotContains('amplifychange', array_column($this->getJson('/api/projects?featured=1&limit=3')->json(), 'slug'));
    }

    public function test_english_falls_back_to_french(): void
    {
        // Le titre anglais de Dambé Funds Sahel est vide : le français s'affiche
        $this->assertSame('Dambé Funds Sahel', $this->getJson('/api/projects?featured=1&lang=en')->json('0.title'));
    }

    public function test_regions(): void
    {
        $json = $this->getJson('/api/regions')->assertOk()->json();
        $this->assertCount(14, $json);
        $this->assertShape([['slug' => 'dakar', 'focalPoint' => null, 'projectsCount' => 0]], $json);
        $this->assertSame(
            ['dakar', 'diourbel', 'fatick', 'kaffrine', 'kaolack', 'kedougou', 'kolda', 'louga', 'matam', 'saint-louis', 'sedhiou', 'tambacounda', 'thies', 'ziguinchor'],
            array_column($json, 'slug')
        );
        $this->assertSame(1, collect($json)->firstWhere('slug', 'sedhiou')['projectsCount']);
    }

    public function test_partners(): void
    {
        $json = $this->getJson('/api/partners')->assertOk()->json();
        $this->assertShape([['name' => 'UNFPA', 'logo' => null, 'url' => null]], $json);
    }

    public function test_social_posts(): void
    {
        $json = $this->getJson('/api/social-posts?limit=6&lang=fr')->assertOk()->json();
        $this->assertCount(6, $json);
        $this->assertShape([[
            'id' => 's1', 'network' => 'facebook', 'date' => '2026-11-10', 'text' => '…',
            'tone' => 'green', 'image' => null, 'url' => null,
        ]], $json);
        foreach ($json as $p) {
            $this->assertContains($p['network'], ['facebook', 'instagram', 'linkedin']);
        }
    }

    public function test_project_idea_form(): void
    {
        Mail::fake();
        $this->postJson('/api/forms/project-idea?lang=fr', [
            'name' => 'Awa Diop', 'phone' => '', 'email' => 'awa@example.org', 'message' => 'Une causerie à Kolda.', 'website' => '',
        ])->assertSuccessful()->assertJson(['ok' => true]);
        $this->assertSame(1, ProjectIdea::count());
    }

    public function test_project_idea_honeypot_saves_nothing(): void
    {
        $this->postJson('/api/forms/project-idea', [
            'name' => 'Robot', 'email' => 'bot@example.org', 'message' => 'spam', 'website' => 'http://spam.example',
        ])->assertOk();
        $this->assertSame(0, ProjectIdea::count());
    }

    public function test_project_idea_validation_is_json_422(): void
    {
        $this->postJson('/api/forms/project-idea', ['name' => '', 'email' => 'pas-un-email', 'message' => ''])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'message']);
    }

    public function test_newsletter_does_not_reveal_existing_address(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'jeune@example.org'])->assertSuccessful();
        $this->postJson('/api/newsletter', ['email' => 'JEUNE@example.org'])->assertSuccessful();
        $this->assertSame(1, NewsletterSubscriber::count());
        $this->postJson('/api/newsletter', ['email' => 'faux'])->assertStatus(422);
    }

    public function test_forms_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/newsletter', ['email' => "j$i@example.org"])->assertSuccessful();
        }
        $this->postJson('/api/newsletter', ['email' => 'j6@example.org'])->assertStatus(429);
    }

    public function test_cors_allows_front_origin(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:5173', 'Access-Control-Request-Method' => 'POST'])
            ->options('/api/newsletter')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
