<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages du site : réponse de l'API (bandeau, référencement, blocs) et gestion dans l'administration.
 */
class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const SLUGS = [
        'accueil', 'actualites', 'communiques', 'reseaux-sociaux', 'agenda', 'domaines', 'projets-en-cours', 'projets-realises',
        'qui-sommes-nous', 'mot-de-la-presidente', 'organigramme', 'presence-nationale', 'associations-membres', 'nos-approches',
        'nos-politiques', 'partenaires', 'documents', 'photos', 'videos', 'espace-presse', 's-engager',
        'contact', 'besoin-d-aide', 'recherche', 'mentions-legales', 'confidentialite', 'cookies', 'conditions-utilisation',
    ];

    private function admin(string $role = 'admin'): User
    {
        return User::create(['name' => 'Test', 'email' => "$role-pages@example.org", 'password' => 'MotDePasse2026', 'role' => $role, 'active' => true]);
    }

    public function test_every_site_page_answers_in_french_and_english(): void
    {
        $this->assertSame(28, Page::count());

        foreach (self::SLUGS as $slug) {
            foreach (['fr', 'en'] as $lang) {
                $json = $this->getJson("/api/pages/$slug?lang=$lang")->assertOk()->json();
                $this->assertSame(['slug', 'path', 'hero', 'seo', 'blocks'], array_keys($json), $slug);
                $this->assertSame(['eyebrow', 'title', 'text', 'image'], array_keys($json['hero']), $slug);
                $this->assertSame(['title', 'description', 'image'], array_keys($json['seo']), $slug);
                $this->assertNotEmpty($json['hero']['title'], "$slug $lang : titre");
                $this->assertNotEmpty($json['hero']['text'], "$slug $lang : sous-titre");
                $this->assertNotEmpty($json['seo']['title'], "$slug $lang : titre SEO");
                $this->assertSame(Page::where('slug', $slug)->value('path'), $json['path']);
            }
        }

        $this->assertSame('ressources/presse', $this->getJson('/api/pages/espace-presse')->json('path'));
        $en = $this->getJson('/api/pages/partenaires?lang=en')->json('hero');
        $this->assertSame(['eyebrow' => 'The Network', 'title' => 'Partners', 'text' => "The institutions, organisations and donors supporting the Network's work.", 'image' => null], $en);
        $this->assertNull($this->getJson('/api/pages/cookies')->json('hero.eyebrow'));
    }

    public function test_starting_blocks(): void
    {
        $types = fn (string $slug) => array_column($this->getJson("/api/pages/$slug")->json('blocks'), 'type');
        $this->assertSame(['text_image', 'key_figures', 'text_image', 'timeline', 'gallery'], $types('qui-sommes-nous'));
        $this->assertSame(['quote', 'rich_text'], $types('mot-de-la-presidente'));
        $this->assertSame(['map'], $types('presence-nationale'));
        $this->assertSame(['project_idea'], $types('contact'));
        $this->assertSame(['helplines', 'steps', 'cta'], $types('besoin-d-aide'));
        $this->assertSame([], $types('actualites'));
        foreach (['mentions-legales', 'confidentialite', 'cookies', 'conditions-utilisation'] as $slug) {
            $this->assertSame(['rich_text'], $types($slug));
        }

        $quote = $this->getJson('/api/pages/mot-de-la-presidente?lang=en')->json('blocks.0.data');
        $this->assertSame('Ndeye Farma NDAO', $quote['name']);
        $this->assertSame('President of the Network', $quote['role']);
        $this->assertNotEmpty($quote['quote']);

        $help = collect($this->getJson('/api/pages/besoin-d-aide?lang=fr')->json('blocks'))->keyBy('type');
        $this->assertSame(['116', '17', '1515', '18'], array_column($help['helplines']['data']['items'], 'number'));
        $this->assertSame("Ligne verte pour la protection de l'enfant", $help['helplines']['data']['items'][0]['label']);
        $this->assertCount(4, $help['steps']['data']['items']);
        $this->assertSame('https://wa.me/221775790119', $help['cta']['data']['button']['path']);
        $this->assertSame('green', $help['cta']['data']['style']);
        $this->assertSame('Child protection helpline', $this->getJson('/api/pages/besoin-d-aide?lang=en')->json('blocks.0.data.items.0.label'));

        $map = $this->getJson('/api/pages/presence-nationale?lang=en')->json('blocks.0.data');
        $this->assertSame('The 14 regions of Senegal', $map['title']);
    }

    public function test_hero_and_seo_images_fall_back(): void
    {
        $page = Page::where('slug', 'qui-sommes-nous')->first();
        $hero = fn () => $this->getJson('/api/pages/qui-sommes-nous')->json();

        $this->assertNull($hero()['hero']['image']);

        Setting::put('banners', ['default' => 'reglages/defaut.jpg', 'opacity' => 30]);
        $this->assertStringEndsWith('/storage/reglages/defaut.jpg', $hero()['hero']['image']);

        Setting::put('banners', ['default' => 'reglages/defaut.jpg', 'le-reseau' => 'reglages/reseau.jpg', 'opacity' => 30]);
        $this->assertStringEndsWith('/storage/reglages/reseau.jpg', $hero()['hero']['image']);
        $this->assertNull($hero()['seo']['image']);

        $page->update(['banner' => 'pages/bandeau.jpg', 'seo_title' => ['fr' => 'Qui sommes-nous - RJPAMGF/ME', 'en' => '']]);
        $json = $hero();
        $this->assertMatchesRegularExpression('#^https?://.+/storage/pages/bandeau\.jpg$#', $json['hero']['image']);
        $this->assertStringEndsWith('/storage/pages/bandeau.jpg', $json['seo']['image']);
        $this->assertSame('Qui sommes-nous - RJPAMGF/ME', $json['seo']['title']);

        $page->update(['og_image' => 'pages/partage.jpg']);
        $this->assertStringEndsWith('/storage/pages/partage.jpg', $hero()['seo']['image']);

        // La page d'accueil (adresse vide) prend l'image par défaut
        $this->assertStringEndsWith('/storage/reglages/defaut.jpg', $this->getJson('/api/pages/accueil')->json('hero.image'));
    }

    public function test_page_found_by_path(): void
    {
        $this->assertSame('qui-sommes-nous', $this->getJson('/api/pages?path=le-reseau/qui-sommes-nous&lang=en')->assertOk()->json('slug'));
        $this->assertSame('Who we are', $this->getJson('/api/pages?path=/en/le-reseau/qui-sommes-nous/&lang=en')->json('hero.title'));
        $this->assertSame('accueil', $this->getJson('/api/pages?path=')->json('slug'));
        $this->getJson('/api/pages?path=nulle-part')->assertNotFound()->assertHeader('content-type', 'application/json');

        Page::where('slug', 'nos-approches')->update(['visible' => false]);
        $this->getJson('/api/pages?path=le-reseau/nos-approches')->assertNotFound();
    }

    public function test_hidden_or_unknown_page_returns_404(): void
    {
        Page::where('slug', 'nos-approches')->update(['visible' => false]);
        $this->getJson('/api/pages/nos-approches')->assertNotFound()->assertHeader('content-type', 'application/json');
        $this->getJson('/api/pages/inconnue')->assertNotFound();
    }

    public function test_video_and_documents_blocks(): void
    {
        $page = Page::where('slug', 'nos-approches')->first();
        $page->blocks()->create(['uid' => 'n1', 'type' => 'video', 'position' => 0, 'visible' => true, 'data' => [
            'title' => ['fr' => 'Notre film', 'en' => 'Our film'], 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'caption' => ['fr' => '', 'en' => ''],
        ]]);
        $page->blocks()->create(['uid' => 'n2', 'type' => 'documents', 'position' => 1, 'visible' => true, 'data' => [
            'eyebrow' => ['fr' => '', 'en' => ''], 'title' => ['fr' => 'Guides', 'en' => 'Guides'],
            'items' => [['title' => ['fr' => 'Guide', 'en' => ''], 'file' => 'documents/2026/11/guide.pdf', 'summary' => ['fr' => '', 'en' => '']]],
        ]]);

        $blocks = $this->getJson('/api/pages/nos-approches?lang=en')->json('blocks');
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $blocks[0]['data']['embedUrl']);
        $this->assertSame('Our film', $blocks[0]['data']['title']);
        $this->assertMatchesRegularExpression('#^https?://.+/storage/documents/2026/11/guide\.pdf$#', $blocks[1]['data']['items'][0]['file']);
    }

    public function test_admin_creates_page_and_manages_blocks(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/pages-du-site')->assertOk()->assertSee('Mentions légales')->assertSee('/ressources/presse');
        $this->get('/admin/pages-du-site/nouvelle')->assertOk();

        // Adresse obligatoire et unique
        $this->post('/admin/pages-du-site', ['title' => ['fr' => 'Sans adresse', 'en' => ''], 'path' => ''])->assertSessionHasErrors('path');
        $this->post('/admin/pages-du-site', ['title' => ['fr' => 'Doublon', 'en' => ''], 'path' => 'contact'])->assertSessionHasErrors('path');

        $this->post('/admin/pages-du-site', [
            'title' => ['fr' => 'Notre histoire', 'en' => 'Our story'], 'path' => '/fr/le-reseau/notre-histoire/',
            'eyebrow' => ['fr' => 'Le Réseau', 'en' => 'The Network'], 'subtitle' => ['fr' => 'Dix ans de mobilisation.', 'en' => ''],
            'seo' => ['seo_title' => ['fr' => '', 'en' => ''], 'seo_description' => ['fr' => '', 'en' => '']], 'visible' => 1,
        ])->assertRedirect(route('admin.blocks.index', 'notre-histoire'));

        $page = Page::where('slug', 'notre-histoire')->first();
        $this->assertSame('le-reseau/notre-histoire', $page->path);
        $this->assertFalse($page->system);
        $json = $this->getJson('/api/pages/notre-histoire?lang=en')->assertOk()->json();
        $this->assertSame('Our story', $json['hero']['title']);
        $this->assertSame('Dix ans de mobilisation.', $json['hero']['text']); // repli sur le français
        $this->assertSame([], $json['blocks']);

        // Ajouter, afficher, dupliquer, supprimer un bloc
        $this->get('/admin/pages/notre-histoire')->assertOk()->assertSee('Ajouter un bloc')->assertSee('Questions fréquentes');
        $this->post('/admin/pages/notre-histoire/blocs', ['type' => 'faq'])->assertRedirect();
        $block = $page->blocks()->first();
        $this->assertFalse($block->visible);
        $this->put("/admin/blocs/{$block->id}", ['data' => [
            'eyebrow' => ['fr' => '', 'en' => ''], 'title' => ['fr' => 'Vos questions', 'en' => ''],
            'items' => [['question' => ['fr' => 'Qui peut adhérer ?', 'en' => ''], 'answer' => ['fr' => 'Les jeunes de 15 à 35 ans.', 'en' => '']]],
        ]])->assertSessionHasNoErrors();
        $this->post("/admin/blocs/{$block->id}/visibilite");
        $this->post("/admin/blocs/{$block->id}/dupliquer")->assertRedirect();

        $blocks = $page->blocks()->get();
        $this->assertCount(2, $blocks);
        $this->assertSame($blocks[0]->data, $blocks[1]->data);
        $this->assertNotSame($blocks[0]->uid, $blocks[1]->uid);
        $this->assertFalse($blocks[1]->visible); // la copie reste masquée
        $this->assertCount(1, $this->getJson('/api/pages/notre-histoire')->json('blocks'));
        $this->assertSame('Qui peut adhérer ?', $this->getJson('/api/pages/notre-histoire')->json('blocks.0.data.items.0.question'));

        $this->delete("/admin/blocs/{$blocks[1]->id}")->assertRedirect();
        $this->assertSame(1, $page->blocks()->count());

        // Masquer la page, puis la supprimer
        $this->post("/admin/pages-du-site/{$page->id}/visibilite")->assertRedirect();
        $this->getJson('/api/pages/notre-histoire')->assertNotFound();
        $this->delete("/admin/pages-du-site/{$page->id}")->assertRedirect(route('admin.pages.index'));
        $this->assertNull(Page::where('slug', 'notre-histoire')->first());
        $this->assertSame(0, PageBlock::where('page_id', $page->id)->count());
    }

    public function test_system_page_cannot_be_deleted_and_keeps_its_address(): void
    {
        $this->actingAs($this->admin());
        $page = Page::where('slug', 'contact')->first();

        $this->delete("/admin/pages-du-site/{$page->id}")->assertSessionHasErrors('page');
        $this->assertNotNull($page->fresh());

        $this->get("/admin/pages-du-site/{$page->id}")->assertOk()->assertSee('Page prévue par le site');
        $this->put("/admin/pages-du-site/{$page->id}", [
            'title' => ['fr' => 'Nous contacter', 'en' => 'Contact us'], 'path' => 'autre-adresse', 'slug' => 'autre',
            'eyebrow' => $page->eyebrow, 'subtitle' => $page->subtitle,
            'seo' => ['seo_title' => ['fr' => '', 'en' => ''], 'seo_description' => $page->seo_description], 'visible' => 1,
        ])->assertSessionHasNoErrors();

        $fresh = $page->fresh();
        $this->assertSame('contact', $fresh->path);
        $this->assertSame('contact', $fresh->slug);
        $this->assertSame('Contact us', $this->getJson('/api/pages/contact?lang=en')->json('hero.title'));
    }

    public function test_translator_edits_page_but_cannot_create_or_delete(): void
    {
        $this->actingAs($this->admin('traducteur'));
        $page = Page::where('slug', 'photos')->first();
        $this->get('/admin/pages-du-site')->assertOk();
        $this->get('/admin/pages-du-site/nouvelle')->assertForbidden();
        $this->post("/admin/pages-du-site/{$page->id}/visibilite")->assertForbidden();
        $this->post('/admin/pages/photos/blocs', ['type' => 'faq'])->assertForbidden();

        $this->put("/admin/pages-du-site/{$page->id}", [
            'title' => ['fr' => 'Changé', 'en' => 'Pictures'], 'eyebrow' => $page->eyebrow, 'subtitle' => $page->subtitle,
            'seo' => ['seo_title' => ['fr' => '', 'en' => ''], 'seo_description' => $page->seo_description], 'visible' => 0,
        ])->assertSessionHasNoErrors();
        $fresh = $page->fresh();
        $this->assertSame('Photos', $fresh->title['fr']);
        $this->assertSame('Pictures', $fresh->title['en']);
        $this->assertTrue($fresh->visible);
    }

    public function test_seeders_can_run_again(): void
    {
        Page::where('slug', 'contact')->update(['title' => ['fr' => 'Titre modifié', 'en' => '']]);
        $before = [Page::count(), PageBlock::count(), MenuItem::count(), Setting::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Page::count(), PageBlock::count(), MenuItem::count(), Setting::count()]);
        $this->assertSame('Titre modifié', Page::where('slug', 'contact')->first()->title['fr']);
    }

    public function test_menu_contains_site_pages(): void
    {
        $paths = collect($this->getJson('/api/settings')->json('menu'))
            ->flatMap(fn ($item) => array_merge([$item['path']], array_column($item['children'] ?? [], 'path')))
            ->unique()->all();

        // Pages présentes dans l'en-tête ou le pied de page, pas dans le menu ;
        // « Mot de la présidente » a été retiré du menu à la demande du Réseau
        $outside = ['accueil', 'recherche', 'mentions-legales', 'confidentialite', 'cookies', 'conditions-utilisation', 'besoin-d-aide', 'mot-de-la-presidente'];
        foreach (Page::whereNotIn('slug', $outside)->pluck('path') as $path) {
            $this->assertContains($path, $paths, "$path absent du menu");
        }
        $this->assertNotContains('besoin-d-aide', $paths);
    }
}
