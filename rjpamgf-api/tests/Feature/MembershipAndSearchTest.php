<?php

namespace Tests\Feature;

use App\Mail\MembershipReceived;
use App\Models\Document;
use App\Models\Event;
use App\Models\Membership;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Formulaire « Devenir membre ou bénévole » et recherche.
 */
class MembershipAndSearchTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function valid(array $extra = []): array
    {
        return array_merge([
            'type' => 'benevole', 'name' => 'Aminata Fall', 'email' => 'aminata@example.org', 'phone' => '+221 77 111 22 33',
            'region' => 'louga', 'age' => 22, 'association' => null, 'motivation' => 'Je veux sensibiliser les filles de mon quartier.', 'consent' => true,
        ], $extra);
    }

    /* ---------- Candidatures ---------- */

    public function test_membership_is_saved_and_mailed(): void
    {
        Mail::fake();
        $this->postJson('/api/forms/membership?lang=en', $this->valid())->assertCreated()->assertExactJson(['ok' => true]);

        $m = Membership::first();
        $this->assertSame('benevole', $m->type);
        $this->assertSame('louga', $m->region_slug);
        $this->assertSame(22, $m->age);
        $this->assertSame('en', $m->lang);
        $this->assertTrue($m->consent);
        Mail::assertSent(MembershipReceived::class, fn ($mail) => $mail->hasTo(config('rjpamgf.team_email')));
    }

    public function test_membership_saved_even_if_mail_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));
        $this->postJson('/api/forms/membership', $this->valid())->assertCreated();
        $this->assertSame(1, Membership::count());
    }

    public function test_membership_validation_errors_by_field(): void
    {
        $this->postJson('/api/forms/membership', [
            'type' => 'autre', 'name' => '', 'email' => 'pas-un-email', 'region' => 'paris', 'age' => 8, 'motivation' => '', 'consent' => false,
        ])->assertStatus(422)->assertJsonValidationErrors(['type', 'name', 'email', 'region', 'age', 'motivation', 'consent']);

        $this->postJson('/api/forms/membership', $this->valid(['motivation' => str_repeat('a', 5001)]))->assertStatus(422)->assertJsonValidationErrors(['motivation']);
        $this->postJson('/api/forms/membership', $this->valid(['consent' => null]))->assertStatus(422)->assertJsonValidationErrors(['consent']);
        $this->assertSame(0, Membership::count());
    }

    public function test_validation_messages_follow_the_language(): void
    {
        $this->postJson('/api/forms/membership?lang=fr', ['name' => '', 'consent' => false])
            ->assertStatus(422)
            ->assertJsonPath('errors.name.0', 'Ce champ est obligatoire.')
            ->assertJsonPath('errors.consent.0', 'Vous devez cocher cette case pour continuer.');
        $this->postJson('/api/forms/project-idea?lang=fr', ['email' => 'faux'])
            ->assertJsonPath('errors.email.0', 'Indiquez une adresse e-mail valide.');
        $this->postJson('/api/forms/membership?lang=en', ['name' => ''])
            ->assertJsonPath('errors.name.0', 'The name field is required.');
    }

    public function test_membership_optional_fields_and_honeypot(): void
    {
        Mail::fake();
        $this->postJson('/api/forms/membership', $this->valid(['type' => 'membre', 'phone' => null, 'region' => null, 'age' => null, 'association' => 'Jeunes de Thiès']))->assertCreated();
        $this->assertSame('Jeunes de Thiès', Membership::first()->association);

        $this->postJson('/api/forms/membership', $this->valid(['website' => 'http://spam.example']))->assertOk();
        $this->assertSame(1, Membership::count());
    }

    public function test_partner_signs_up_for_an_organization(): void
    {
        Mail::fake();
        $this->postJson('/api/forms/membership?lang=fr', $this->valid(['type' => 'partenaire', 'organization' => null]))
            ->assertStatus(422)->assertJsonValidationErrors(['organization']);
        $this->postJson('/api/forms/membership', $this->valid(['type' => 'partenaire', 'organization' => 'ONG Avenir', 'organization_website' => 'pas une adresse']))
            ->assertStatus(422)->assertJsonValidationErrors(['organization_website']);

        $this->postJson('/api/forms/membership', $this->valid([
            'type' => 'partenaire', 'organization' => 'ONG Avenir', 'organization_type' => 'ong',
            'organization_website' => 'https://avenir.example.org', 'association' => 'Ignorée',
        ]))->assertCreated();

        $partner = Membership::first();
        $this->assertTrue($partner->isPartner());
        $this->assertSame(['ONG Avenir', 'ONG / association', 'https://avenir.example.org'], [$partner->organization, $partner->organizationTypeLabel(), $partner->website]);
        $this->assertNull($partner->age);
        $this->assertNull($partner->association);
        Mail::assertSent(MembershipReceived::class);

        $this->actingAs(User::create(['name' => 'Com', 'email' => 'com2@example.org', 'password' => 'MotDePasse2026', 'role' => 'communication', 'active' => true]));
        $this->get('/admin/candidatures?type=partenaire')->assertOk()->assertSee('ONG Avenir');
        $this->get("/admin/candidatures/{$partner->id}")->assertOk()->assertSee('Proposition de partenariat');
    }

    public function test_membership_is_throttled(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/forms/membership', $this->valid(['email' => "j$i@example.org"]))->assertCreated();
        }
        $this->postJson('/api/forms/membership', $this->valid())->assertStatus(429);
    }

    public function test_memberships_in_admin(): void
    {
        $m = Membership::create(['type' => 'membre', 'name' => 'Ousmane Diop', 'email' => 'o@example.org', 'motivation' => 'Agir.', 'consent' => true]);
        $this->actingAs(User::create(['name' => 'Com', 'email' => 'com@example.org', 'password' => 'MotDePasse2026', 'role' => 'communication', 'active' => true]));

        $this->get('/admin')->assertOk()->assertSee('Candidatures à traiter');
        $this->get('/admin/candidatures')->assertOk()->assertSee('Ousmane Diop');
        $this->get('/admin/candidatures?type=benevole')->assertOk()->assertDontSee('Ousmane Diop');
        $this->get("/admin/candidatures/{$m->id}")->assertOk()->assertSee('Agir.');
        $this->post("/admin/candidatures/{$m->id}/traitee")->assertRedirect();
        $this->assertNotNull($m->fresh()->handled_at);
        $csv = $this->get('/admin/candidatures/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Ousmane Diop', $csv);
        $this->delete("/admin/candidatures/{$m->id}")->assertRedirect(route('admin.memberships.index'));
        $this->assertSame(0, Membership::count());

        $this->actingAs(User::create(['name' => 'Rédac', 'email' => 'r@example.org', 'password' => 'MotDePasse2026', 'role' => 'redacteur', 'active' => true]));
        $this->get('/admin/candidatures')->assertForbidden();
    }

    /* ---------- Recherche ---------- */

    public function test_search_needs_two_characters(): void
    {
        $this->getJson('/api/search?q=a')->assertOk()->assertExactJson([]);
        $this->getJson('/api/search')->assertOk()->assertExactJson([]);
    }

    public function test_search_across_content(): void
    {
        Document::create(['slug' => 'guide-kolda', 'title' => ['fr' => 'Guide de sensibilisation', 'en' => 'Awareness guide'], 'summary' => ['fr' => 'Outils pour Kolda.', 'en' => ''], 'date' => '2026-04-01', 'file' => 'x.pdf']);
        Event::create(['slug' => 'forum-kolda', 'title' => ['fr' => 'Forum régional de Kolda', 'en' => 'Kolda regional forum'], 'start_date' => now()->addWeek()]);
        Event::create(['slug' => 'brouillon-kolda', 'title' => ['fr' => 'Kolda brouillon', 'en' => ''], 'start_date' => now()->addWeek(), 'status' => 'draft']);
        News::where('slug', 'points-focaux-formation')->update(['status' => 'draft']);

        $json = $this->getJson('/api/search?q=kolda&lang=fr')->assertOk()->json();
        $this->assertSame(['type', 'title', 'excerpt', 'path', 'date'], array_keys($json[0]));
        $types = array_column($json, 'type');
        foreach (['event', 'document'] as $type) {
            $this->assertContains($type, $types);
        }
        $paths = array_column($json, 'path');
        $this->assertContains('actualites/agenda/forum-kolda', $paths);
        $this->assertNotContains('actualites/agenda/brouillon-kolda', $paths);

        // Titre d'abord : le document ne cite Kolda que dans son résumé
        $this->assertSame('document', end($json)['type']);
        $this->assertSame('Outils pour Kolda.', end($json)['excerpt']);

        // Sans accents ni majuscules, en anglais avec repli sur le français
        $this->assertContains('le-reseau/qui-sommes-nous', array_column($this->getJson('/api/search?q=QUI SOMMES')->json(), 'path'));
        $en = $this->getJson('/api/search?q=awareness&lang=en')->json();
        $this->assertSame('Awareness guide', $en[0]['title']);
        $this->assertSame('ressources/documents', $en[0]['path']);
        $this->assertSame('2026-04-01', $en[0]['date']);
        $this->assertContains('domain', array_column($this->getJson('/api/search?q=egalite')->json(), 'type'));
        $this->assertContains('policy', array_column($this->getJson('/api/search?q=inclusion&lang=en')->json(), 'type'));
        $this->assertContains('project', array_column($this->getJson('/api/search?q=dambe')->json(), 'type'));
        $this->assertCount(1, $this->getJson('/api/search?q=kolda&limit=1')->json());

        // Actualité publiée trouvée, brouillon non
        $news = array_column($this->getJson('/api/search?q=tolerance')->json(), 'path');
        $this->assertContains('actualites/6-fevrier-tolerance-zero', $news);
        $this->assertNotContains('actualites/points-focaux-formation', array_column($this->getJson('/api/search?q=points focaux')->json(), 'path'));
    }
}
