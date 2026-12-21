<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\PageBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ouvre chaque écran de l'administration et vérifie les règles des profils.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $role, array $extra = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role), 'email' => "$role@example.org", 'password' => 'MotDePasse2026',
            'role' => $role, 'active' => true,
        ], $extra));
    }

    public function test_login_page_and_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/connexion')->assertOk()->assertSee("Espace d'administration");

        $this->user('communication');
        $this->post('/admin/connexion', ['email' => 'communication@example.org', 'password' => 'MotDePasse2026'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Tableau de bord');
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $this->user('redacteur', ['active' => false]);
        $this->post('/admin/connexion', ['email' => 'redacteur@example.org', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_every_admin_screen_renders(): void
    {
        $this->actingAs($this->user('admin'));

        foreach (['/admin', '/admin/pages/accueil', '/admin/reglages', '/admin/menu', '/admin/idees', '/admin/newsletter', '/admin/utilisateurs', '/admin/utilisateurs/create'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (array_keys(config('admin_resources')) as $resource) {
            $this->get("/admin/contenus/$resource")->assertOk();
            $first = (config("admin_resources.$resource.model"))::first();
            if ($first) {
                $this->get("/admin/contenus/$resource/{$first->id}")->assertOk();
            }
            if (config("admin_resources.$resource.creatable", true)) {
                $this->get("/admin/contenus/$resource/nouveau")->assertOk();
            }
        }
        foreach (PageBlock::all() as $block) {
            $this->get("/admin/blocs/{$block->id}")->assertOk()->assertSee($block->typeLabel());
        }
    }

    public function test_editing_hero_block_updates_api_and_keeps_history(): void
    {
        $this->actingAs($this->user('communication'));
        $block = PageBlock::where('type', 'hero')->first();
        $data = $block->data;
        $data['title']['fr'] = 'Avec les Jeunes, ensemble pour les filles';
        $data['primary']['_enabled'] = 1;
        $data['secondary']['_enabled'] = 1;
        $data['badge']['_enabled'] = 0;

        $this->put("/admin/blocs/{$block->id}", ['data' => $data])->assertSessionHasNoErrors();

        $hero = collect($this->getJson('/api/pages/accueil?lang=fr')->json('blocks'))->firstWhere('type', 'hero');
        $this->assertSame('Avec les Jeunes, ensemble pour les filles', $hero['data']['title']);
        $this->assertNull($hero['data']['badge']);
        $this->assertSame(1, $block->revisions()->count());
    }

    public function test_highlight_must_be_in_title(): void
    {
        $this->actingAs($this->user('admin'));
        $block = PageBlock::where('type', 'hero')->first();
        $data = $block->data;
        $data['highlight']['fr'] = 'Mot absent';
        $this->put("/admin/blocs/{$block->id}", ['data' => $data])->assertSessionHasErrors('data.highlight.fr');
    }

    public function test_block_order_and_visibility(): void
    {
        $this->actingAs($this->user('admin'));
        $partners = PageBlock::where('type', 'partners')->first();
        $this->post("/admin/blocs/{$partners->id}/deplacer/up")->assertRedirect();
        $this->assertSame('partners', $this->getJson('/api/pages/accueil')->json('blocks.0.type'));

        $this->post("/admin/blocs/{$partners->id}/visibilite")->assertRedirect();
        $this->assertNotContains('partners', array_column($this->getJson('/api/pages/accueil')->json('blocks'), 'type'));
    }

    public function test_writer_cannot_publish_directly(): void
    {
        $this->actingAs($this->user('redacteur'));
        $this->post('/admin/contenus/news', [
            'title' => ['fr' => 'Atelier à Thiès', 'en' => ''], 'date' => '2026-11-01', 'category' => 'terrain',
            'tone' => 'green', 'status' => 'published',
        ])->assertSessionHasNoErrors();
        $this->assertSame('pending', News::where('slug', 'atelier-a-thies')->value('status'));
        $this->get('/admin/reglages')->assertForbidden();
    }

    public function test_focal_point_only_sees_own_region(): void
    {
        $this->actingAs($this->user('point_focal', ['region_slug' => 'kolda']));
        $this->get('/admin/contenus/news')->assertOk()->assertSee('6 février')->assertDontSee('Renforcement des capacités');
    }

    public function test_translator_cannot_change_french(): void
    {
        $this->actingAs($this->user('traducteur'));
        $block = PageBlock::where('type', 'newsletter')->first();
        $data = $block->data;
        $data['title'] = ['fr' => 'Titre modifié', 'en' => 'Stay in touch'];
        $this->put("/admin/blocs/{$block->id}", ['data' => $data])->assertSessionHasNoErrors();

        $fresh = $block->fresh()->data['title'];
        $this->assertSame('Restez informé·e', $fresh['fr']);
        $this->assertSame('Stay in touch', $fresh['en']);
    }

    public function test_settings_update_feeds_api(): void
    {
        $this->actingAs($this->user('admin'));
        $this->put('/admin/reglages', [
            'site' => ['name' => 'RJPAMGF/ME', 'fullName' => ['fr' => 'Réseau', 'en' => 'Network'], 'slogan' => ['fr' => 'Slogan', 'en' => '']],
            'contact' => ['address' => 'Dakar', 'phone' => '+221 77 000 00 00', 'email' => 'contact@example.org', 'whatsapp' => '+221 77 000 00 00'],
            'socials' => ['facebook' => 'https://www.facebook.com/RJMGF', 'instagram' => '', 'x' => '', 'linkedin' => ''],
        ])->assertSessionHasNoErrors();

        $json = $this->getJson('/api/settings?lang=en')->json();
        $this->assertSame('221770000000', $json['contact']['whatsapp']);
        $this->assertSame('Slogan', $json['site']['slogan']);
        $this->assertCount(1, $json['socials']);
    }
}
