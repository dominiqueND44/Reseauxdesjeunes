<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Policy;
use App\Models\Region;
use App\Models\TeamGroup;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Rubrique « Le Réseau » : page Qui sommes-nous, politiques, points focaux, organigramme.
 */
class NetworkApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin', 'email' => 'admin-test@example.org', 'password' => 'MotDePasse2026',
            'role' => 'admin', 'active' => true,
        ]);
    }

    private function assertKeys(array $expected, array $actual, string $where = ''): void
    {
        $keys = array_keys($actual);
        sort($keys);
        sort($expected);
        $this->assertSame($expected, $keys, $where);
    }

    /* ---------- Page « Qui sommes-nous » ---------- */

    public function test_who_we_are_page_in_french_and_english(): void
    {
        $fr = $this->getJson('/api/pages/qui-sommes-nous?lang=fr')->assertOk()->json();
        $this->assertKeys(['slug', 'path', 'hero', 'seo', 'blocks'], $fr);
        $this->assertSame('qui-sommes-nous', $fr['slug']);
        $this->assertSame('Qui sommes-nous', $fr['seo']['title']);
        $this->assertStringContainsString('14 régions', $fr['seo']['description']);
        $this->assertSame(['text_image', 'key_figures', 'text_image', 'timeline', 'gallery'], array_column($fr['blocks'], 'type'));

        [$intro, $figures, $mission, $timeline, $gallery] = array_column($fr['blocks'], 'data');
        $this->assertKeys(['eyebrow', 'title', 'text', 'image', 'imageAlt', 'reverse'], $intro);
        $this->assertFalse($intro['reverse']);
        $this->assertTrue($mission['reverse']);
        $this->assertNull($intro['image']);
        $this->assertStringContainsString("\n\n", $intro['text']);
        $this->assertSame(14, $figures['items'][0]['value']);
        $this->assertSame(['2015', '2016', "Aujourd'hui", '2030'], array_column($timeline['items'], 'year'));
        $this->assertKeys(['year', 'title', 'text'], $timeline['items'][0]);
        $this->assertCount(6, $gallery['items']);
        $this->assertKeys(['image', 'caption'], $gallery['items'][0]);

        $en = $this->getJson('/api/pages/qui-sommes-nous?lang=en')->assertOk()->json();
        $this->assertSame('Who we are', $en['seo']['title']);
        $this->assertSame('Today', $en['blocks'][3]['data']['items'][2]['year']);
        $this->assertSame('Key milestones', $en['blocks'][3]['data']['title']);
    }

    public function test_values_items_have_photo_keys(): void
    {
        $values = collect($this->getJson('/api/pages/accueil')->json('blocks'))->firstWhere('type', 'values');
        foreach ($values['data']['items'] as $item) {
            $this->assertKeys(['icon', 'image', 'imageAlt', 'title', 'text'], $item);
            $this->assertNull($item['image']);
        }
    }

    public function test_values_photo_upload_returns_absolute_url(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $block = PageBlock::where('type', 'values')->first();
        $data = $block->data;
        $data['items'][0]['imageAlt'] = ['fr' => 'Jeunes en causerie', 'en' => 'Young people talking'];
        $data['items'][0]['image__upload'] = UploadedFile::fake()->image('photo.jpg', 1200, 750);

        $this->put("/admin/blocs/{$block->id}", ['data' => $data])->assertSessionHasNoErrors();

        $item = collect($this->getJson('/api/pages/accueil?lang=en')->json('blocks'))->firstWhere('type', 'values')['data']['items'][0];
        $this->assertMatchesRegularExpression('#^https?://.+/storage/blocs/.+\.jpg$#', $item['image']);
        $this->assertSame('Young people talking', $item['imageAlt']);
    }

    public function test_gallery_photo_is_required(): void
    {
        $this->actingAs($this->admin());
        $block = PageBlock::where('type', 'gallery')->first();
        $this->put("/admin/blocs/{$block->id}", ['data' => $block->data])->assertSessionHasErrors('data.items.0.image');
    }

    public function test_page_blocks_can_be_added_ordered_hidden_and_removed(): void
    {
        $this->actingAs($this->admin());
        $page = Page::where('slug', 'qui-sommes-nous')->first();
        $this->get('/admin/pages/qui-sommes-nous')->assertOk()->assertSee('Historique')->assertSee('Galerie photos');

        // Type inconnu
        $this->post('/admin/pages/qui-sommes-nous/blocs', ['type' => 'inconnu'])->assertSessionHasErrors('type');

        $this->post('/admin/pages/qui-sommes-nous/blocs', ['type' => 'timeline'])->assertRedirect();
        $new = $page->blocks()->get()->last();
        $this->assertSame('timeline', $new->type);
        $this->assertFalse($new->visible);
        $this->assertEquals(['fr' => '', 'en' => ''], $new->data['title']);
        $this->assertCount(5, $this->getJson('/api/pages/qui-sommes-nous')->json('blocks'));

        $this->post("/admin/blocs/{$new->id}/visibilite")->assertRedirect();
        $this->post("/admin/blocs/{$new->id}/deplacer/up")->assertRedirect();
        $types = array_column($this->getJson('/api/pages/qui-sommes-nous')->json('blocks'), 'type');
        $this->assertSame(['text_image', 'key_figures', 'text_image', 'timeline', 'timeline', 'gallery'], $types);

        $this->delete("/admin/blocs/{$new->id}")->assertRedirect(route('admin.blocks.index', 'qui-sommes-nous'));
        $this->assertCount(5, $this->getJson('/api/pages/qui-sommes-nous')->json('blocks'));
    }

    /* ---------- Politiques ---------- */

    public function test_policies_list(): void
    {
        $json = $this->getJson('/api/policies?lang=fr')->assertOk()->json();
        $this->assertSame(['protection-de-l-enfance', 'ne-pas-nuire', 'genre-et-inclusion'], array_column($json, 'slug'));
        $this->assertSame(['shield', 'hand', 'balance'], array_column($json, 'icon'));
        $this->assertKeys(['slug', 'icon', 'title', 'summary', 'file', 'updatedAt'], $json[0]);
        $this->assertSame("Politique de protection de l'enfance", $json[0]['title']);
        $this->assertNull($json[0]['file']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $json[0]['updatedAt']);

        $this->assertSame('Child protection policy', $this->getJson('/api/policies?lang=en')->json('0.title'));

        Policy::where('slug', 'ne-pas-nuire')->update(['visible' => false]);
        $this->assertSame(['protection-de-l-enfance', 'genre-et-inclusion'], array_column($this->getJson('/api/policies')->json(), 'slug'));
    }

    public function test_policy_detail_and_404(): void
    {
        Policy::where('slug', 'genre-et-inclusion')->update(['body' => ['fr' => "Premier paragraphe.\n\nSecond.", 'en' => '']]);

        $json = $this->getJson('/api/policies/genre-et-inclusion?lang=en')->assertOk()->json();
        $this->assertKeys(['slug', 'icon', 'title', 'summary', 'file', 'updatedAt', 'body'], $json);
        $this->assertSame('Gender and inclusion policy', $json['title']);
        $this->assertSame("Premier paragraphe.\n\nSecond.", $json['body']); // repli sur le français
        $this->assertNull($this->getJson('/api/policies/ne-pas-nuire')->json('body'));

        $this->getJson('/api/policies/inconnue')->assertNotFound()->assertHeader('content-type', 'application/json');
        Policy::where('slug', 'ne-pas-nuire')->update(['visible' => false]);
        $this->getJson('/api/policies/ne-pas-nuire')->assertNotFound();
    }

    public function test_policy_pdf_upload_and_removal(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $policy = Policy::where('slug', 'ne-pas-nuire')->first();
        $fields = [
            'title' => $policy->title, 'slug' => $policy->slug, 'icon' => $policy->icon,
            'summary' => $policy->summary, 'body' => ['fr' => '', 'en' => ''], 'visible' => 1,
        ];

        // Un fichier qui n'est pas un PDF est refusé
        $this->put("/admin/contenus/policies/{$policy->id}", $fields + [
            'file__upload' => UploadedFile::fake()->createWithContent('faux.pdf', 'pas un pdf'),
        ])->assertSessionHasErrors('file');

        $pdf = UploadedFile::fake()->createWithContent('Politique Ne pas nuire.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF");
        $this->put("/admin/contenus/policies/{$policy->id}", $fields + ['file__upload' => $pdf])->assertSessionHasNoErrors();

        $path = $policy->fresh()->file;
        $this->assertStringStartsWith('documents/', $path);
        Storage::disk('public')->assertExists($path);
        $url = $this->getJson('/api/policies/ne-pas-nuire')->json('file');
        $this->assertMatchesRegularExpression('#^https?://.+/storage/documents/.+\.pdf$#', $url);
        $this->assertStringContainsString('politique-ne-pas-nuire', $url);

        // Suppression : le fichier disparaît et l'API renvoie null
        $this->put("/admin/contenus/policies/{$policy->id}", $fields + ['file' => $path, 'file__remove' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->getJson('/api/policies/ne-pas-nuire')->json('file'));
        Storage::disk('public')->assertMissing($path);
    }

    /* ---------- Points focaux ---------- */

    public function test_focal_points(): void
    {
        $this->assertSame([], $this->getJson('/api/focal-points')->assertOk()->json());

        Region::where('slug', 'ziguinchor')->update(['focal_point' => 'Awa Diatta', 'focal_phone' => '+221 77 000 00 01', 'focal_email' => 'awa@example.org']);
        Region::where('slug', 'kolda')->update([
            'focal_point' => 'Moussa Baldé', 'focal_phone' => '+221 77 000 00 02', 'focal_email' => 'moussa@example.org',
            'focal_bio' => ['fr' => 'Animateur de la cellule de Kolda.', 'en' => 'Leads the Kolda unit.'],
            'focal_photo' => 'regions/moussa.jpg', 'focal_show_contact' => true,
        ]);

        $json = $this->getJson('/api/focal-points?lang=en')->assertOk()->json();
        $this->assertSame(['kolda', 'ziguinchor'], array_column(array_column($json, 'region'), 'slug')); // ordre officiel
        $this->assertKeys(['region', 'name', 'photo', 'bio', 'phone', 'email'], $json[0]);
        $this->assertSame(['slug' => 'kolda', 'name' => 'Kolda'], $json[0]['region']);
        $this->assertSame('Leads the Kolda unit.', $json[0]['bio']);
        $this->assertMatchesRegularExpression('#^https?://.+/storage/regions/moussa\.jpg$#', $json[0]['photo']);
        $this->assertSame('+221 77 000 00 02', $json[0]['phone']);
        $this->assertSame('moussa@example.org', $json[0]['email']);

        // Contact non autorisé : null
        $this->assertNull($json[1]['phone']);
        $this->assertNull($json[1]['email']);
        $this->assertNull($json[1]['photo']);
        $this->assertNull($json[1]['bio']);
    }

    public function test_region_detail_adds_focal_point_fields(): void
    {
        Region::where('slug', 'kolda')->update(['focal_point' => 'Moussa Baldé', 'focal_phone' => '77', 'focal_email' => 'm@example.org']);

        $json = $this->getJson('/api/regions/kolda?lang=fr')->assertOk()->json();
        foreach (['slug', 'name', 'focalPoint', 'description', 'projects', 'news'] as $old) {
            $this->assertArrayHasKey($old, $json); // rien n'est retiré
        }
        $this->assertNull($json['focalPointPhoto']);
        $this->assertNull($json['focalPointBio']);
        $this->assertNull($json['focalPointPhone']);
        $this->assertNull($json['focalPointEmail']);

        Region::where('slug', 'kolda')->update(['focal_show_contact' => true]);
        $json = $this->getJson('/api/regions/kolda')->json();
        $this->assertSame('77', $json['focalPointPhone']);
        $this->assertSame('m@example.org', $json['focalPointEmail']);

        // La liste des régions ne change pas
        $this->assertSame(['slug', 'focalPoint', 'projectsCount'], array_keys($this->getJson('/api/regions')->json('0')));
    }

    /* ---------- Organigramme ---------- */

    public function test_team(): void
    {
        $json = $this->getJson('/api/team?lang=fr')->assertOk()->json();
        $this->assertSame(['presidence', 'bureau-executif', 'commissions'], array_column($json, 'slug'));
        $this->assertKeys(['slug', 'title', 'description', 'parent', 'members'], $json[0]);
        $this->assertSame([null, 'presidence', 'bureau-executif'], array_column($json, 'parent'));
        $this->assertNull($json[0]['description']);
        $this->assertCount(1, $json[0]['members']);
        $this->assertSame([], $json[1]['members']);

        $member = $json[0]['members'][0];
        $this->assertKeys(['id', 'name', 'role', 'photo', 'bio', 'email', 'linkedin', 'region', 'lead'], $member);
        $this->assertTrue($member['lead']);
        $this->assertIsInt($member['id']);
        $this->assertSame('Ndeye Farma NDAO', $member['name']);
        $this->assertSame('Présidente du Réseau', $member['role']);
        $this->assertNull($member['region']);

        $this->assertSame('President of the Network', $this->getJson('/api/team?lang=en')->json('0.members.0.role'));
        $this->assertSame('Presidency', $this->getJson('/api/team?lang=en')->json('0.title'));

        $board = TeamGroup::where('slug', 'bureau-executif')->first();
        TeamMember::create(['team_group_id' => $board->id, 'name' => 'Fatou Sow', 'role' => ['fr' => 'Trésorière', 'en' => ''], 'region_slug' => 'thies', 'position' => 2]);
        TeamMember::create(['team_group_id' => $board->id, 'name' => 'Masqué', 'role' => ['fr' => 'Test', 'en' => ''], 'visible' => false]);
        $members = $this->getJson('/api/team?lang=en')->json('1.members');
        $this->assertSame(['Fatou Sow'], array_column($members, 'name'));
        $this->assertSame('Thiès', $members[0]['region']);
        $this->assertSame('Trésorière', $members[0]['role']); // repli sur le français

        TeamGroup::where('slug', 'commissions')->update(['visible' => false]);
        $this->assertSame(['presidence', 'bureau-executif'], array_column($this->getJson('/api/team')->json(), 'slug'));
    }

    public function test_team_tree_is_managed_in_admin(): void
    {
        $this->actingAs($this->admin());
        $board = TeamGroup::where('slug', 'bureau-executif')->first();
        $committees = TeamGroup::where('slug', 'commissions')->first();

        // Deux branches sous le bureau
        $this->post('/admin/contenus/team_groups', [
            'title' => ['fr' => 'Cellules régionales', 'en' => 'Regional units'], 'parent_id' => $board->id, 'visible' => 1,
        ])->assertSessionHasNoErrors();
        $units = TeamGroup::where('slug', 'cellules-regionales')->first();
        $this->assertSame($board->id, $units->parent_id);
        $this->assertSame('bureau-executif', collect($this->getJson('/api/team')->json())->firstWhere('slug', 'cellules-regionales')['parent']);

        // Un niveau ne peut pas descendre sous l'un de ses sous-niveaux
        $this->put("/admin/contenus/team_groups/{$board->id}", [
            'title' => ['fr' => 'Bureau exécutif', 'en' => 'Executive board'], 'parent_id' => $committees->id, 'visible' => 1,
        ])->assertSessionHasErrors('parent_id');
        $this->assertSame(TeamGroup::where('slug', 'presidence')->value('id'), $board->fresh()->parent_id);

        // Liste en arbre ; les flèches échangent seulement des niveaux voisins
        $this->get('/admin/contenus/team_groups')->assertOk()->assertSeeInOrder(['Présidence', 'Bureau exécutif', 'Commissions', 'Cellules régionales']);
        $this->post("/admin/contenus/team_groups/{$units->id}/deplacer/up")->assertRedirect();
        $this->assertLessThan($committees->fresh()->position, $units->fresh()->position);
        $this->get('/admin/contenus/team_groups')->assertSeeInOrder(['Bureau exécutif', 'Cellules régionales', 'Commissions']);

        // Parent masqué : le niveau remonte au sommet sur le site
        $board->update(['visible' => false]);
        $this->assertNull(collect($this->getJson('/api/team')->json())->firstWhere('slug', 'commissions')['parent']);
    }

    public function test_team_members_move_within_their_level(): void
    {
        $this->actingAs($this->admin());
        $board = TeamGroup::where('slug', 'bureau-executif')->first();
        $president = TeamMember::first();
        $a = TeamMember::create(['team_group_id' => $board->id, 'name' => 'Awa', 'role' => ['fr' => 'Vice-présidente', 'en' => ''], 'position' => 1]);
        $b = TeamMember::create(['team_group_id' => $board->id, 'name' => 'Binta', 'role' => ['fr' => 'Secrétaire', 'en' => ''], 'position' => 2]);

        // Premier de son niveau : « monter » ne le fait pas passer devant la présidente
        $this->post("/admin/contenus/team_members/{$a->id}/deplacer/up")->assertRedirect();
        $this->post("/admin/contenus/team_members/{$b->id}/deplacer/up")->assertRedirect();
        $this->assertSame(['Binta', 'Awa'], array_column($this->getJson('/api/team')->json('1.members'), 'name'));
        $this->assertSame(0, $president->fresh()->position);
    }

    public function test_team_member_admin_form(): void
    {
        $this->actingAs($this->admin());
        $group = TeamGroup::where('slug', 'commissions')->first();
        $this->post('/admin/contenus/team_members', [
            'name' => 'Ibrahima Diallo', 'team_group_id' => $group->id,
            'role' => ['fr' => 'Chargé de communication', 'en' => 'Communications officer'],
            'region_slug' => 'matam', 'linkedin' => 'https://www.linkedin.com/in/exemple', 'visible' => 1,
        ])->assertSessionHasNoErrors();

        $member = $this->getJson('/api/team?lang=en')->json('2.members.0');
        $this->assertSame('Communications officer', $member['role']);
        $this->assertSame('Matam', $member['region']);
        $this->assertSame('https://www.linkedin.com/in/exemple', $member['linkedin']);
        $this->get('/admin/contenus/team_members')->assertOk()->assertSee('Ibrahima Diallo');
    }

    /* ---------- Menu et seeders ---------- */

    public function test_menu_contains_network_pages(): void
    {
        $paths = collect($this->getJson('/api/settings')->json('menu'))->pluck('children')->flatten(1)->pluck('path')->all();
        foreach (['le-reseau/qui-sommes-nous', 'le-reseau/organigramme', 'le-reseau/nos-politiques'] as $path) {
            $this->assertContains($path, $paths);
        }
    }

    public function test_seeders_can_run_again_without_duplicates(): void
    {
        Policy::where('slug', 'ne-pas-nuire')->update(['summary' => ['fr' => 'Modifié dans l\'administration', 'en' => '']]);
        $before = [Page::count(), PageBlock::count(), Policy::count(), TeamGroup::count(), TeamMember::count(), MenuItem::count(), Region::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Page::count(), PageBlock::count(), Policy::count(), TeamGroup::count(), TeamMember::count(), MenuItem::count(), Region::count()]);
        $this->assertSame("Modifié dans l'administration", Policy::where('slug', 'ne-pas-nuire')->first()->summary['fr']);
    }

    public function test_new_admin_screens_render(): void
    {
        $this->actingAs($this->admin());
        foreach (['policies', 'team_groups', 'team_members'] as $resource) {
            $this->get("/admin/contenus/$resource")->assertOk();
            $this->get("/admin/contenus/$resource/nouveau")->assertOk();
        }
        $this->get('/admin/contenus/policies/'.Policy::first()->id)->assertOk()->assertSee('Document PDF');
        $this->get('/admin/contenus/regions/'.Region::first()->id)->assertOk()->assertSee('Photo du point focal');
    }
}
